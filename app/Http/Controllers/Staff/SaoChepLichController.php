<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Services\DatBaoPhongService;
use App\Services\SuatChieuKhaDungService;
use App\Services\SuatChieuService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaoChepLichController extends Controller
{
    public function xem(Request $request, string $loai)
    {
        $data = $request->validate([
            'nguon' => 'nullable|required_with:dich|date_format:Y-m-d',
            'dich' => 'nullable|required_with:nguon|date_format:Y-m-d',
            'thu' => 'nullable|integer|between:1,7',
        ]);
        $dich = Carbon::parse($data['dich'] ?? now()->toDateString())->startOfWeek();
        $nguon = Carbon::parse($data['nguon'] ?? $dich->copy()->subWeek()->toDateString())->startOfWeek();
        $thu = (int) ($data['thu'] ?? 0);
        $hang = collect();
        if ($request->filled('nguon')) {
            $this->kiemTraTuan($nguon, $dich);
            $hang = $this->nguon($loai, $nguon, $thu)->orderBy('gio_bat_dau')->get()->map(function ($muc) use ($loai, $dich) {
                $dong = $this->dong($loai, $muc, $dich);

                return $dong + ['loi' => $this->loi($loai, $muc, $dong)];
            });
            $hang = $hang->sortBy(['ngay', 'gio_bat_dau']);
        }

        return view('staff.quan_ly.sao_chep_lich', compact('loai', 'nguon', 'dich', 'thu', 'hang'));
    }

    public function luu(Request $request, string $loai)
    {
        $data = $request->validate([
            'nguon' => 'required|date_format:Y-m-d', 'dich' => 'required|date_format:Y-m-d',
            'thu' => 'nullable|integer|between:1,7',
            'chon' => 'required|array|min:1|max:200', 'chon.*' => 'integer|distinct|min:1',
            'gio' => 'required|array',
        ], ['chon.required' => 'Hãy chọn ít nhất một dòng để sao chép.']);
        $nguon = Carbon::parse($data['nguon'])->startOfWeek();
        $dich = Carbon::parse($data['dich'])->startOfWeek();
        $this->kiemTraTuan($nguon, $dich);
        $ids = array_map('intval', $data['chon']);
        $thu = (int) ($data['thu'] ?? 0);
        $query = $this->nguon($loai, $nguon, $thu)->whereKey($ids);
        $taiNguyen = $loai === 'suat-chieu' ? 'phong_chieu_id' : 'nhan_vien_id';
        $taiNguyenIds = (clone $query)->pluck($taiNguyen)->unique()->sort()->values();
        $lop = $loai === 'suat-chieu' ? PhongChieu::class : NhanVien::class;
        $gio = validator(array_intersect_key($data['gio'], array_flip($ids)), array_reduce($ids, function ($rules, $id) {
            $rules[$id.'.bat_dau'] = 'required|date_format:H:i';
            $rules[$id.'.ket_thuc'] = 'required|date_format:H:i';

            return $rules;
        }, []))->validate();

        $soDong = DB::transaction(function () use ($query, $ids, $loai, $dich, $gio, $lop, $taiNguyen, $taiNguyenIds) {
            $lop::whereKey($taiNguyenIds)->orderBy('id')->lockForUpdate()->get();
            $mucs = $query->orderBy('id')->get();
            abort_unless($mucs->count() === count($ids) && $mucs->every(fn ($muc) => $taiNguyenIds->contains($muc->{$taiNguyen})), 403);

            foreach ($mucs as $muc) {
                $dong = $this->dong($loai, $muc, $dich, $gio[$muc->id]);
                if ($loi = $this->loi($loai, $muc, $dong)) {
                    throw ValidationException::withMessages(['lich' => $dong['ten'].' · '.$dong['ngay'].' '.$dong['gio_bat_dau'].' — '.$loi]);
                }
                if ($loai === 'suat-chieu') {
                    app(SuatChieuService::class)->tao(Request::create('/', 'POST', [
                        ...$muc->only(['phim_id', 'phong_chieu_id', 'gia_ve_goc', 'gia_ve_doi', 'dinh_dang', 'ngon_ngu_hien_thi', 'ghi_chu']),
                        'ngay_chieu' => $dong['ngay'], 'gio_bat_dau' => $dong['gio_bat_dau'], 'gio_ket_thuc' => $dong['gio_ket_thuc'],
                    ]), (int) auth('staff')->user()->chi_nhanh_id);
                } else {
                    app(PhanCaController::class)->taoCaDaKhoaNhanVien([
                        ...$muc->only(['chi_nhanh_id', 'nhan_vien_id', 'ghi_chu']), 'trang_thai' => 'di_lam',
                        'ngay_lam' => $dong['ngay'], 'gio_bat_dau' => $dong['gio_bat_dau'], 'gio_ket_thuc' => $dong['gio_ket_thuc'],
                    ]);
                }
            }

            return $mucs->count();
        }, 3);

        return redirect()->route('staff.quanly.saochep.xem', [
            'loai' => $loai, 'nguon' => $nguon->toDateString(), 'dich' => $dich->toDateString(), 'thu' => $thu ?: null,
        ])->with('thongbao', 'Đã sao chép '.$soDong.' dòng lịch.');
    }

    private function nguon(string $loai, Carbon $tuan, int $thu)
    {
        $chiNhanh = auth('staff')->user()->chi_nhanh_id;
        $ngay = $loai === 'suat-chieu' ? 'ngay_chieu' : 'ngay_lam';
        $query = $loai === 'suat-chieu'
            ? SuatChieu::with('phim', 'phongChieu.chiNhanh')->whereHas('phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanh))
            : PhanCa::with('nhanVien')->where('chi_nhanh_id', $chiNhanh)->where('trang_thai', 'di_lam');

        return $thu
            ? $query->where($ngay, $tuan->copy()->addDays($thu - 1)->toDateString())
            : $query->whereBetween($ngay, [$tuan->toDateString(), $tuan->copy()->addDays(6)->toDateString()]);
    }

    private function dong(string $loai, SuatChieu|PhanCa $muc, Carbon $dich, ?array $gio = null): array
    {
        $suat = $loai === 'suat-chieu';
        $ngayGoc = $suat ? Carbon::parse($muc->ngay_chieu) : $muc->ngay_lam;

        return [
            'id' => $muc->id,
            'ten' => $suat ? $muc->phim->ten_phim.' · '.$muc->phongChieu->ten_phong : ($muc->nhanVien?->ho_ten ?? 'Nhân viên đã xóa'),
            'ngay' => $dich->copy()->addDays($ngayGoc->dayOfWeekIso - 1)->toDateString(),
            'gio_bat_dau' => $gio['bat_dau'] ?? substr($muc->gio_bat_dau, 0, 5),
            'gio_ket_thuc' => $gio['ket_thuc'] ?? substr($muc->gio_ket_thuc, 0, 5),
        ];
    }

    private function loi(string $loai, SuatChieu|PhanCa $muc, array $dong): ?string
    {
        $batDau = Carbon::parse($dong['ngay'].' '.$dong['gio_bat_dau']);
        $ketThuc = Carbon::parse($dong['ngay'].' '.$dong['gio_ket_thuc']);
        if (! $batDau->isFuture() || $ketThuc->lte($batDau)) {
            return 'Chọn giờ tương lai với giờ kết thúc sau giờ bắt đầu trong cùng ngày.';
        }
        if ($loai === 'suat-chieu') {
            if ($muc->phongChieu->trang_thai !== 'hoat_dong' || $muc->phongChieu->chiNhanh->trang_thai !== 'hoat_dong') {
                return 'Phòng hoặc chi nhánh đang tạm ngừng.';
            }
            if (! in_array($muc->phim->trang_thai, SuatChieuService::TRANG_THAI_PHIM_CHO_PHEP, true)
                || ($muc->phim->ngay_khoi_chieu && $dong['ngay'] < $muc->phim->ngay_khoi_chieu)) {
                return 'Phim chưa được chiếu vào ngày đã chọn.';
            }
            if (app(DatBaoPhongService::class)->trungPhong($muc->phong_chieu_id, $batDau, $ketThuc)
                || app(SuatChieuKhaDungService::class)->suatChieuBiTrung($muc->phong_chieu_id, $dong['ngay'], $dong['gio_bat_dau'], $dong['gio_ket_thuc'])) {
                return 'Trùng lịch chiếu, lịch bao phòng hoặc thời gian dọn phòng.';
            }

            return null;
        }
        $nhanVien = $muc->nhanVien;
        if (! $nhanVien?->canPhanCa() || $nhanVien->trang_thai !== 'dang_lam' || (int) $nhanVien->chi_nhanh_id !== (int) $muc->chi_nhanh_id) {
            return 'Nhân viên không còn đủ điều kiện phân ca tại chi nhánh.';
        }
        if (PhanCa::where('nhan_vien_id', $muc->nhan_vien_id)->where('ngay_lam', $dong['ngay'])
            ->where('gio_bat_dau', '<', $dong['gio_ket_thuc'])->where('gio_ket_thuc', '>', $dong['gio_bat_dau'])->exists()) {
            return 'Nhân viên đã có ca hoặc lịch nghỉ trùng giờ.';
        }

        return null;
    }

    private function kiemTraTuan(Carbon $nguon, Carbon $dich): void
    {
        if ($nguon->eq($dich) || $dich->copy()->endOfWeek()->isPast()) {
            throw ValidationException::withMessages(['dich' => 'Chọn tuần đích khác tuần nguồn và còn thời gian xếp lịch.']);
        }
    }
}
