<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BaoTri;
use App\Models\NhanVien;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Models\VeCombo;
use App\Services\ThongKeService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private array $vaiTroVanHanh = [
        'thu_ngan' => 'Thu ngân',
        'nhan_vien_ban_ve' => 'Nhân viên bán vé',
        'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
        'nhan_vien_soat_ve' => 'Nhân viên soát vé',
        'ky_thuat_vien' => 'Kỹ thuật viên',
    ];

    public function chu(Request $request, ThongKeService $thongKeService)
    {
        [$tuNgay, $denNgay] = $thongKeService->khoangNgayMacDinh($request->tu_ngay, $request->den_ngay);
        $nam = (int) ($request->nam ?: now()->format('Y'));
        $tongQuan = $thongKeService->tongQuan(null, $tuNgay, $denNgay);
        $doanhThuTheoChiNhanh = $thongKeService->doanhThuTheoChiNhanh($tuNgay, $denNgay);
        $doanhThuTheoPhim = $thongKeService->doanhThuTheoPhim(null, $tuNgay, $denNgay);
        $doanhThuTheoNgay = $thongKeService->doanhThuTheoNgay(null, $tuNgay, $denNgay);
        $doanhThuTheoThang = $thongKeService->doanhThuTheoThang(null, $nam);
        $doanhThuTheoNguon = $thongKeService->doanhThuTheoNguon(null, $tuNgay, $denNgay);

        return view('staff.dashboard.chu', compact(
            'tongQuan',
            'doanhThuTheoChiNhanh',
            'doanhThuTheoPhim',
            'doanhThuTheoNgay',
            'doanhThuTheoThang',
            'doanhThuTheoNguon',
            'tuNgay',
            'denNgay',
            'nam'
        ));
    }

    public function quanLy(ThongKeService $thongKeService)
    {
        $chiNhanhId = $this->chiNhanhDangQuanLy();
        $homNay = now()->toDateString();
        $tongQuan = $thongKeService->tongQuan($chiNhanhId, $homNay, $homNay);

        $donQuayChoThanhToan = Ve::where('nguon_dat', 'truc_tiep')
            ->where('trang_thai', 'cho_thanh_toan')
            ->whereHas('suatChieu.phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
            ->get()
            ->pluck(fn (Ve $ve) => $ve->ma_dat_ve ?: $ve->ma_ve)
            ->unique()
            ->count();

        $veOnlineCanHoanTien = Ve::where('nguon_dat', 'online')
            ->where('trang_thai', 'da_huy')
            ->whereNotNull('bill_ngay_giao_dich')
            ->whereHas('suatChieu.phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
            ->count();

        $veChuaSoatHomNay = Ve::where('trang_thai', 'da_thanh_toan')
            ->where('da_soat_ve', false)
            ->whereHas('suatChieu', fn ($query) => $query->whereDate('ngay_chieu', $homNay))
            ->whereHas('suatChieu.phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
            ->count();

        $comboChoGiao = VeCombo::where('da_giao', false)
            ->whereHas('ve', function ($query) use ($chiNhanhId, $homNay) {
                $query->where('trang_thai', 'da_thanh_toan')
                    ->whereHas('suatChieu', fn ($suat) => $suat->whereDate('ngay_chieu', $homNay))
                    ->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId));
            })
            ->sum('so_luong');

        $baoLoiMoi = BaoTri::where('trang_thai', 'moi')
            ->whereHas('phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
            ->count();
        $baoLoiChoMoLai = BaoTri::where('trang_thai', 'da_sua')
            ->whereHas('phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
            ->count();

        $suatChieusHomNay = SuatChieu::with([
            'phim',
            'phongChieu' => fn ($query) => $query->withCount('ghes'),
        ])
            ->withCount(['ves as ve_da_ban' => fn ($query) => $query->where('trang_thai', 'da_thanh_toan')])
            ->whereDate('ngay_chieu', $homNay)
            ->whereHas('phongChieu', fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
            ->orderBy('gio_bat_dau')
            ->get();

        $nhanViensHomNay = NhanVien::with([
            'nhatKyDangXuatGanNhat',
            'phanCas' => function ($query) use ($homNay) {
                $query->whereDate('ngay_lam', $homNay)->orderBy('gio_bat_dau');
            },
        ])
            ->where('chi_nhanh_id', $chiNhanhId)
            ->where('trang_thai', 'dang_lam')
            ->whereIn('vai_tro', array_keys($this->vaiTroVanHanh))
            ->orderBy('ho_ten')
            ->get();

        $nhanVienTreCa = NhanVien::with(['phanCas' => function ($query) use ($homNay, $chiNhanhId) {
            $query->whereDate('ngay_lam', $homNay)
                ->where('chi_nhanh_id', $chiNhanhId)->whereNull('bat_dau_thuc_te')->where('trang_thai', 'di_lam')
                ->where('gio_bat_dau', '<=', now()->format('H:i:s'));
        }])
            ->where('chi_nhanh_id', $chiNhanhId)
            ->where('trang_thai', 'dang_lam')
            ->whereIn('vai_tro', array_keys($this->vaiTroVanHanh))
            ->whereHas('phanCas', function ($query) use ($homNay, $chiNhanhId) {
                $query->whereDate('ngay_lam', $homNay)
                    ->where('chi_nhanh_id', $chiNhanhId)->whereNull('bat_dau_thuc_te')->where('trang_thai', 'di_lam')
                    ->where('gio_bat_dau', '<=', now()->format('H:i:s'));
            })
            ->orderBy('ho_ten')
            ->get();

        $vaiTros = $this->vaiTroVanHanh;

        return view('staff.dashboard.quan_ly', compact(
            'tongQuan',
            'donQuayChoThanhToan',
            'veOnlineCanHoanTien',
            'veChuaSoatHomNay',
            'comboChoGiao',
            'baoLoiMoi',
            'baoLoiChoMoLai',
            'suatChieusHomNay',
            'nhanViensHomNay',
            'nhanVienTreCa',
            'vaiTros',
            'homNay'
        ));
    }

    public function thongKe(Request $request, ThongKeService $thongKeService)
    {
        $chiNhanhId = $this->chiNhanhDangQuanLy();

        [$tuNgay, $denNgay] = $thongKeService->khoangNgayMacDinh($request->tu_ngay, $request->den_ngay);
        $nam = (int) ($request->nam ?: now()->format('Y'));
        $tongQuan = $thongKeService->tongQuan($chiNhanhId, $tuNgay, $denNgay);
        $doanhThuTheoPhim = $thongKeService->doanhThuTheoPhim($chiNhanhId, $tuNgay, $denNgay);
        $doanhThuTheoNgay = $thongKeService->doanhThuTheoNgay($chiNhanhId, $tuNgay, $denNgay);
        $doanhThuTheoThang = $thongKeService->doanhThuTheoThang($chiNhanhId, $nam);
        $doanhThuTheoNguon = $thongKeService->doanhThuTheoNguon($chiNhanhId, $tuNgay, $denNgay);
        $thongKeBanVeTheoNhanVien = $thongKeService->thongKeBanVe(null, $chiNhanhId, $tuNgay, $denNgay);
        $thongKeThuNganTheoNhanVien = $thongKeService->thongKeThuNgan(null, $chiNhanhId, $tuNgay, $denNgay);
        $thongKeSoatVeTheoNhanVien = $thongKeService->thongKeSoatVe(null, $chiNhanhId, $tuNgay, $denNgay);
        $thongKeDichVuTheoNhanVien = $thongKeService->thongKeDichVu(null, $chiNhanhId, $tuNgay, $denNgay);
        $thongKeKyThuatTheoNhanVien = $thongKeService->thongKeKyThuat(null, $chiNhanhId, $tuNgay, $denNgay);

        return view('staff.dashboard.quan_ly_thong_ke', compact(
            'tongQuan',
            'doanhThuTheoPhim',
            'doanhThuTheoNgay',
            'doanhThuTheoThang',
            'doanhThuTheoNguon',
            'thongKeBanVeTheoNhanVien',
            'thongKeThuNganTheoNhanVien',
            'thongKeDichVuTheoNhanVien',
            'thongKeSoatVeTheoNhanVien',
            'thongKeKyThuatTheoNhanVien',
            'tuNgay',
            'denNgay',
            'nam'
        ));
    }

    public function thuNgan()
    {
        return view('staff.dashboard.thu_ngan');
    }

    public function banVe()
    {
        return view('staff.dashboard.ban_ve');
    }

    public function dichVu()
    {
        return view('staff.dashboard.dich_vu');
    }

    public function soatVe()
    {
        return view('staff.dashboard.soat_ve');
    }

    public function kyThuat()
    {
        return view('staff.dashboard.ky_thuat');
    }

    private function chiNhanhDangQuanLy(): int
    {
        $chiNhanhId = auth('staff')->user()->chi_nhanh_id;
        abort_if(! $chiNhanhId, 403, 'Tài khoản chưa được phân công chi nhánh.');

        return (int) $chiNhanhId;
    }
}
