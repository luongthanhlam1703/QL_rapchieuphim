<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Notifications\StaffNotification;
use App\Services\NhatKyThaoTacService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PhanCaController extends Controller
{
    public function tuan(Request $request)
    {
        $data = $request->validate(['ngay' => 'nullable|date_format:Y-m-d']);
        $dauTuan = Carbon::parse($data['ngay'] ?? now()->toDateString())->startOfWeek();
        $cuoiTuan = $dauTuan->copy()->endOfWeek();
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $ngays = collect(range(0, 6))->map(fn ($i) => $dauTuan->copy()->addDays($i));
        $nhanViens = NhanVien::where('chi_nhanh_id', $chiNhanhId)->whereIn('vai_tro', $this->vaiTroNhanVien)->where('trang_thai', 'dang_lam')
            ->with(['phanCas' => fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId)->whereBetween('ngay_lam', [$dauTuan->toDateString(), $cuoiTuan->toDateString()])->orderBy('gio_bat_dau')])->orderBy('ho_ten')->get();

        return view('staff.phan_ca.tuan', compact('nhanViens', 'dauTuan', 'cuoiTuan', 'ngays'));
    }

    private array $vaiTroNhanVien = [
        'thu_ngan',
        'nhan_vien_ban_ve',
        'nhan_vien_dich_vu',
        'nhan_vien_soat_ve',
        'ky_thuat_vien',
    ];

    public function danhSach(Request $request)
    {
        $request->validate(['ngay' => 'nullable|date_format:Y-m-d']);
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $ngay = $request->query('ngay', now()->toDateString());

        $phanCas = PhanCa::with('nhanVien')
            ->where('chi_nhanh_id', $chiNhanhId)
            ->whereDate('ngay_lam', $ngay)
            ->orderBy('gio_bat_dau')
            ->paginate(20)
            ->withQueryString();

        $tongHop = [
            'di_lam' => PhanCa::where('chi_nhanh_id', $chiNhanhId)->whereDate('ngay_lam', $ngay)->where('trang_thai', 'di_lam')->count(),
            'nghi' => PhanCa::where('chi_nhanh_id', $chiNhanhId)->whereDate('ngay_lam', $ngay)->where('trang_thai', 'nghi')->count(),
            'co_phep' => PhanCa::where('chi_nhanh_id', $chiNhanhId)->whereDate('ngay_lam', $ngay)->where('trang_thai', 'co_phep')->count(),
        ];
        $nhanVienChuaCoCa = NhanVien::where('chi_nhanh_id', $chiNhanhId)
            ->whereIn('vai_tro', $this->vaiTroNhanVien)
            ->where('trang_thai', 'dang_lam')
            ->whereDoesntHave('phanCas', fn ($query) => $query->whereDate('ngay_lam', $ngay))
            ->orderBy('ho_ten')
            ->get();

        return view('staff.phan_ca.danh_sach', compact('phanCas', 'ngay', 'tongHop', 'nhanVienChuaCoCa'));
    }

    public function themMoi(Request $request)
    {
        $this->chiNhanhDangQuanLy();
        $data = $request->validate(['ngay' => 'nullable|date_format:Y-m-d', 'nhan_vien_id' => 'nullable|integer|min:1']);
        if (! empty($data['nhan_vien_id'])) {
            $this->kiemTraNhanVien($data['nhan_vien_id']);
        }

        return view('staff.phan_ca.form', [
            'phanCa' => new PhanCa(['ngay_lam' => $data['ngay'] ?? now()->toDateString(), 'nhan_vien_id' => $data['nhan_vien_id'] ?? null, 'trang_thai' => 'di_lam']),
            'nhanViens' => $this->nhanVienTrongChiNhanh(),
            'action' => route('staff.quanly.phanca.luu'),
            'method' => 'POST',
        ]);
    }

    public function luu(Request $request)
    {
        $data = $this->validateDuLieu($request);
        $data['chi_nhanh_id'] = $this->chiNhanhDangQuanLy();
        $this->kiemTraNhanVien($data['nhan_vien_id']);
        if ($caTrung = $this->caBiTrung($data)) {
            return back()
                ->withInput()
                ->withErrors(['gio_bat_dau' => 'Nhân viên đã có ca trùng giờ: '.$this->dinhDangGio($caTrung->gio_bat_dau).' - '.$this->dinhDangGio($caTrung->gio_ket_thuc).'.']);
        }

        DB::transaction(function () use ($data) {
            NhanVien::whereKey($data['nhan_vien_id'])->lockForUpdate()->firstOrFail();
            $this->taoCaDaKhoaNhanVien($data);
        });

        return redirect()->route('staff.quanly.phanca.danhsach', ['ngay' => $data['ngay_lam']])->with('thongbao', 'Đã tạo ca làm việc.');
    }

    public function taoCaDaKhoaNhanVien(array $data): PhanCa
    {
        $this->baoLoiCaTrung($data);
        $phanCa = PhanCa::create($data);
        $this->ghiNhatKy($phanCa, 'tao', null, $this->anhChupCa($phanCa));
        $this->thongBaoCa($phanCa, 'Bạn được phân ca làm việc');

        return $phanCa;
    }

    public function sua(PhanCa $phanCa)
    {
        $this->kiemTraChiNhanh($phanCa);

        return view('staff.phan_ca.form', [
            'phanCa' => $phanCa,
            'nhanViens' => $this->nhanVienTrongChiNhanh(),
            'action' => route('staff.quanly.phanca.capnhat', $phanCa),
            'method' => 'PUT',
        ]);
    }

    public function capNhat(Request $request, PhanCa $phanCa)
    {
        $this->kiemTraChiNhanh($phanCa);
        $data = $this->validateDuLieu($request);
        $data['chi_nhanh_id'] = $this->chiNhanhDangQuanLy();
        $this->kiemTraNhanVien($data['nhan_vien_id']);
        if ($caTrung = $this->caBiTrung($data, $phanCa)) {
            return back()
                ->withInput()
                ->withErrors(['gio_bat_dau' => 'Nhân viên đã có ca trùng giờ: '.$this->dinhDangGio($caTrung->gio_bat_dau).' - '.$this->dinhDangGio($caTrung->gio_ket_thuc).'.']);
        }

        DB::transaction(function () use ($phanCa, $data) {
            NhanVien::whereIn('id', [$phanCa->nhan_vien_id, $data['nhan_vien_id']])->orderBy('id')->lockForUpdate()->get();
            $phanCa = PhanCa::lockForUpdate()->findOrFail($phanCa->id);
            $this->kiemTraChiNhanh($phanCa);
            $this->baoVeCaDaLam($phanCa);
            $this->baoLoiCaTrung($data, $phanCa);
            if ((int) $phanCa->nhan_vien_id !== (int) $data['nhan_vien_id']) {
                $this->thongBaoCa($phanCa, 'Ca làm việc của bạn đã được chuyển cho nhân viên khác');
            }
            $truoc = $this->anhChupCa($phanCa);
            $phanCa->update($data);
            $phanCa->unsetRelation('nhanVien');
            $this->ghiNhatKy($phanCa, 'sua', $truoc, $this->anhChupCa($phanCa));
            $this->thongBaoCa($phanCa, 'Ca làm việc của bạn đã được cập nhật');
        });

        return redirect()->route('staff.quanly.phanca.danhsach', ['ngay' => $data['ngay_lam']])->with('thongbao', 'Đã cập nhật ca làm việc.');
    }

    public function xoa(PhanCa $phanCa)
    {
        $this->kiemTraChiNhanh($phanCa);
        $ngay = $phanCa->ngay_lam->toDateString();
        DB::transaction(function () use ($phanCa) {
            $phanCa = PhanCa::lockForUpdate()->findOrFail($phanCa->id);
            $this->kiemTraChiNhanh($phanCa);
            $this->baoVeCaDaLam($phanCa);
            $this->thongBaoCa($phanCa, 'Ca làm việc của bạn đã được xóa');
            $this->ghiNhatKy($phanCa, 'xoa', $this->anhChupCa($phanCa), null);
            $phanCa->delete();
        });

        return redirect()->route('staff.quanly.phanca.danhsach', ['ngay' => $ngay])->with('thongbao', 'Đã xóa ca làm việc.');
    }

    private function anhChupCa(PhanCa $phanCa): array
    {
        return $phanCa->anhChupLich() + ['nhan_vien' => $phanCa->nhanVien->ho_ten, 'ghi_chu' => $phanCa->ghi_chu];
    }

    private function ghiNhatKy(PhanCa $phanCa, string $hanhDong, ?array $truoc, ?array $sau): void
    {
        $dongTu = ['tao' => 'tạo', 'sua' => 'sửa', 'xoa' => 'xóa'][$hanhDong];
        $tomTat = auth('staff')->user()->ho_ten.' đã '.$dongTu.' ca '.$phanCa->ngay_lam->format('d/m/Y')
            .' của '.$phanCa->nhanVien->ho_ten.': ';
        $gio = fn (array $ca) => $ca['gio_bat_dau'].'-'.$ca['gio_ket_thuc'];
        $tomTat .= $truoc && $sau ? $gio($truoc).' → '.$gio($sau) : $gio($sau ?? $truoc);
        app(NhatKyThaoTacService::class)->ghi('phan_ca.'.$hanhDong, $phanCa->chi_nhanh_id, $tomTat, [
            'doi_tuong' => $phanCa, 'nhan_vien_lien_quan_id' => $phanCa->nhan_vien_id,
            'truoc' => $truoc, 'sau' => $sau,
        ]);
    }

    private function thongBaoCa(PhanCa $phanCa, string $tieuDe): void
    {
        $trangThai = ['di_lam' => 'Đi làm', 'nghi' => 'Nghỉ', 'co_phep' => 'Nghỉ có phép'];
        $phanCa->nhanVien->notify(new StaffNotification([
            'loai' => 'phan_ca',
            'tieu_de' => $tieuDe,
            'noi_dung' => 'Ngày '.$phanCa->ngay_lam->format('d/m/Y')
                .' · '.$this->dinhDangGio($phanCa->gio_bat_dau).' - '.$this->dinhDangGio($phanCa->gio_ket_thuc)
                .' · '.($trangThai[$phanCa->trang_thai] ?? $phanCa->trang_thai)
                .($phanCa->ghi_chu ? "\nGhi chú: ".$phanCa->ghi_chu : ''),
            'ngay_lam' => $phanCa->ngay_lam->toDateString(),
            'nguoi_gui' => auth('staff')->user()->ho_ten,
        ]));
    }

    private function validateDuLieu(Request $request): array
    {
        return $request->validate([
            'nhan_vien_id' => 'required|exists:nhan_vien,id',
            'ngay_lam' => 'required|date',
            'gio_bat_dau' => 'required|date_format:H:i',
            'gio_ket_thuc' => 'required|date_format:H:i|after:gio_bat_dau',
            'trang_thai' => 'required|in:di_lam,nghi,co_phep',
            'ghi_chu' => 'nullable|string',
        ], [
            'gio_bat_dau.required' => 'Vui lòng nhập giờ bắt đầu.',
            'gio_bat_dau.date_format' => 'Giờ bắt đầu phải theo định dạng 24 giờ HH:mm (00:00–23:59).',
            'gio_ket_thuc.required' => 'Vui lòng nhập giờ kết thúc.',
            'gio_ket_thuc.date_format' => 'Giờ kết thúc phải theo định dạng 24 giờ HH:mm (00:00–23:59).',
            'gio_ket_thuc.after' => 'Giờ kết thúc phải sau giờ bắt đầu trong cùng ngày.',
        ]);
    }

    private function nhanVienTrongChiNhanh()
    {
        return NhanVien::where('chi_nhanh_id', $this->chiNhanhDangQuanLy())
            ->whereIn('vai_tro', $this->vaiTroNhanVien)
            ->where('trang_thai', 'dang_lam')
            ->orderBy('ho_ten')
            ->get();
    }

    private function kiemTraNhanVien(int $nhanVienId): void
    {
        $hopLe = $this->nhanVienTrongChiNhanh()->contains('id', $nhanVienId);

        if (! $hopLe) {
            abort(403, 'Nhân viên không thuộc chi nhánh hoặc không phải vai trò được phân ca.');
        }
    }

    private function kiemTraChiNhanh(PhanCa $phanCa): void
    {
        if ((int) $phanCa->chi_nhanh_id !== $this->chiNhanhDangQuanLy()) {
            abort(403, 'Bạn không được quản lý ca ngoài chi nhánh.');
        }
    }

    private function caBiTrung(array $data, ?PhanCa $phanCaHienTai = null): ?PhanCa
    {
        if ($data['trang_thai'] !== 'di_lam') {
            return null;
        }

        return PhanCa::where('nhan_vien_id', $data['nhan_vien_id'])
            ->where('trang_thai', 'di_lam')
            ->whereDate('ngay_lam', $data['ngay_lam'])
            ->where('gio_bat_dau', '<', $data['gio_ket_thuc'])
            ->where('gio_ket_thuc', '>', $data['gio_bat_dau'])
            ->when($phanCaHienTai, fn ($query) => $query->whereKeyNot($phanCaHienTai->id))
            ->orderBy('gio_bat_dau')
            ->first();
    }

    private function dinhDangGio(?string $gio): string
    {
        return $gio ? substr($gio, 0, 5) : '-';
    }

    private function baoVeCaDaLam(PhanCa $ca): void
    {
        if ($ca->bat_dau_thuc_te || $ca->ket_thuc_thuc_te) {
            throw ValidationException::withMessages(['ca_lam' => 'Không sửa hoặc xóa ca đã ghi nhận giờ làm; cần giữ lịch sử nhân viên.']);
        }
    }

    private function baoLoiCaTrung(array $data, ?PhanCa $ca = null): void
    {
        if ($this->caBiTrung($data, $ca)) {
            throw ValidationException::withMessages(['gio_bat_dau' => 'Nhân viên đã có ca đi làm trùng giờ.']);
        }
    }

    private function chiNhanhDangQuanLy(): int
    {
        $chiNhanhId = auth('staff')->user()->chi_nhanh_id;

        abort_if(! $chiNhanhId, 403, 'Tài khoản chưa được phân công chi nhánh.');

        return (int) $chiNhanhId;
    }
}
