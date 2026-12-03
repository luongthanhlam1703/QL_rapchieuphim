<?php

namespace App\Services;

use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\YeuCauCa;
use App\Notifications\StaffNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YeuCauCaService
{
    public function gui(NhanVien $staff, PhanCa $ca, array $data): void
    {
        abort_unless($staff->canPhanCa() && (int) $ca->nhan_vien_id === (int) $staff->id && (int) $ca->chi_nhanh_id === (int) $staff->chi_nhanh_id, 403);
        DB::transaction(function () use ($staff, $ca, $data) {
            $staff = NhanVien::lockForUpdate()->findOrFail($staff->id);
            $ca = PhanCa::lockForUpdate()->findOrFail($ca->id);
            $this->kiemTraCa($ca, $staff);
            if (YeuCauCa::where('phan_ca_id', $ca->id)->where('trang_thai', 'cho_duyet')->exists()) {
                throw ValidationException::withMessages(['yeu_cau' => 'Ca này đã có yêu cầu đang chờ duyệt.']);
            }
            if ($data['loai'] === 'doi_ca') {
                $this->nguoiThay($staff, (int) $data['nhan_vien_thay_id']);
            }
            YeuCauCa::create([
                'chi_nhanh_id' => $staff->chi_nhanh_id, 'nhan_vien_id' => $staff->id, 'phan_ca_id' => $ca->id,
                'loai' => $data['loai'], 'ly_do' => $data['ly_do'], 'ca_goc' => $ca->anhChupLich(),
                'nhan_vien_thay_id' => $data['loai'] === 'doi_ca' ? $data['nhan_vien_thay_id'] : null,
            ]);
            foreach (NhanVien::where('chi_nhanh_id', $staff->chi_nhanh_id)->where('vai_tro', 'quan_ly')->where('trang_thai', 'dang_lam')->get() as $manager) {
                $manager->notify(new StaffNotification(['tieu_de' => 'Yêu cầu ca làm mới', 'noi_dung' => $staff->ho_ten.' gửi yêu cầu '.($data['loai'] === 'nghi' ? 'xin nghỉ' : 'đổi ca').' ngày '.$ca->ngay_lam->format('d/m/Y').'.']));
            }
        });
    }

    public function duyet(NhanVien $manager, YeuCauCa $yeuCau, array $data): void
    {
        abort_unless((int) $manager->chi_nhanh_id === (int) $yeuCau->chi_nhanh_id, 403);
        DB::transaction(function () use ($manager, $yeuCau, $data) {
            $yeuCau = YeuCauCa::lockForUpdate()->findOrFail($yeuCau->id);
            if ($yeuCau->trang_thai !== 'cho_duyet') {
                throw ValidationException::withMessages(['yeu_cau' => 'Yêu cầu đã được xử lý.']);
            }
            // Lock recipients before checking overlaps, like the shift editor.
            NhanVien::whereIn('id', array_filter([$yeuCau->nhan_vien_id, $yeuCau->nhan_vien_thay_id]))->orderBy('id')->lockForUpdate()->get();
            $ca = PhanCa::lockForUpdate()->find($yeuCau->phan_ca_id);
            $truoc = $yeuCau->only(['loai', 'nhan_vien_id', 'nhan_vien_thay_id', 'trang_thai', 'phan_hoi']);
            $truoc['ca'] = $ca?->anhChupLich();
            if ($data['quyet_dinh'] === 'duyet') {
                if (! $ca || $ca->anhChupLich() != $yeuCau->ca_goc || (int) $ca->chi_nhanh_id !== (int) $manager->chi_nhanh_id) {
                    throw ValidationException::withMessages(['yeu_cau' => 'Lịch ca đã thay đổi hoặc bị xóa. Hãy từ chối và yêu cầu nhân viên gửi lại.']);
                }
                $this->kiemTraCa($ca, $yeuCau->nhanVien);
                if ($yeuCau->loai === 'nghi') {
                    $ca->update(['trang_thai' => 'co_phep']);
                } else {
                    $thay = $this->nguoiThay($yeuCau->nhanVien, (int) $yeuCau->nhan_vien_thay_id);
                    if (PhanCa::where('nhan_vien_id', $thay->id)->whereDate('ngay_lam', $ca->ngay_lam)->where('trang_thai', 'di_lam')
                        ->where('gio_bat_dau', '<', $ca->gio_ket_thuc)->where('gio_ket_thuc', '>', $ca->gio_bat_dau)->exists()) {
                        throw ValidationException::withMessages(['yeu_cau' => 'Nhân viên nhận ca đang có ca trùng giờ.']);
                    }
                    $ca->update(['nhan_vien_id' => $thay->id]);
                    $thay->notify(new StaffNotification(['loai' => 'phan_ca', 'ngay_lam' => $ca->ngay_lam->toDateString(), 'tieu_de' => 'Bạn được phân ca thay', 'noi_dung' => 'Ca ngày '.$ca->ngay_lam->format('d/m/Y').' '.$ca->gio_bat_dau.' - '.$ca->gio_ket_thuc.' đã được quản lý phân cho bạn.']));
                }
            }
            $yeuCau->update(['trang_thai' => $data['quyet_dinh'] === 'duyet' ? 'da_duyet' : 'tu_choi', 'nguoi_duyet_id' => $manager->id, 'phan_hoi' => $data['phan_hoi'] ?? null, 'duyet_luc' => now()]);
            $sau = $yeuCau->only(['loai', 'nhan_vien_id', 'nhan_vien_thay_id', 'trang_thai', 'phan_hoi']);
            $sau['ca'] = $ca?->anhChupLich();
            $sau['nguoi_xin'] = $yeuCau->nhanVien->ho_ten;
            $sau['nguoi_thay'] = $yeuCau->nhanVienThay?->ho_ten;
            app(NhatKyThaoTacService::class)->ghi('yeu_cau_ca.'.($data['quyet_dinh'] === 'duyet' ? 'duyet' : 'tu_choi'),
                $yeuCau->chi_nhanh_id,
                $manager->ho_ten.' đã '.($data['quyet_dinh'] === 'duyet' ? 'duyệt' : 'từ chối').' yêu cầu '
                    .($yeuCau->loai === 'nghi' ? 'xin nghỉ' : 'đổi ca').' của '.$yeuCau->nhanVien->ho_ten
                    .' ngày '.$yeuCau->ca_goc['ngay_lam'].'.',
                ['doi_tuong' => $yeuCau, 'nhan_vien_lien_quan_id' => $yeuCau->nhan_vien_id, 'truoc' => $truoc, 'sau' => $sau]);
            $yeuCau->nhanVien->notify(new StaffNotification(['tieu_de' => 'Kết quả yêu cầu ca làm', 'noi_dung' => 'Yêu cầu ngày '.$yeuCau->ca_goc['ngay_lam'].' đã '.($data['quyet_dinh'] === 'duyet' ? 'được duyệt' : 'bị từ chối').'. '.($data['phan_hoi'] ?? ''), 'nguoi_gui' => $manager->ho_ten]));
        });
    }

    private function kiemTraCa(PhanCa $ca, NhanVien $staff): void
    {
        if ($ca->bat_dau_thuc_te || now()->gte($ca->batDauDuKien()) || $ca->trang_thai !== 'di_lam'
            || (int) $ca->nhan_vien_id !== (int) $staff->id || (int) $ca->chi_nhanh_id !== (int) $staff->chi_nhanh_id || $staff->trang_thai !== 'dang_lam' || ! $staff->canPhanCa()) {
            throw ValidationException::withMessages(['yeu_cau' => 'Chỉ được yêu cầu hoặc duyệt thay đổi ca đi làm chưa bắt đầu và vẫn thuộc nhân viên trong chi nhánh.']);
        }
    }

    private function nguoiThay(NhanVien $staff, int $id): NhanVien
    {
        $thay = NhanVien::whereKey($id)->where('chi_nhanh_id', $staff->chi_nhanh_id)->where('vai_tro', $staff->vai_tro)->where('trang_thai', 'dang_lam')->where('id', '!=', $staff->id)->first();
        if (! $thay) {
            throw ValidationException::withMessages(['nhan_vien_thay_id' => 'Người nhận ca phải đang làm việc, cùng vai trò và cùng chi nhánh.']);
        }

        return $thay;
    }
}
