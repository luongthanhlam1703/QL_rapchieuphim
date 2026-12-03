<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\BaoTri;
use App\Models\ChiNhanh;
use App\Models\DatBaoPhong;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\NhatKyDangNhap;
use App\Models\NhatKyThaoTac;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Models\VeCombo;
use App\Models\YeuCauCa;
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
        $lichTheoRap = SuatChieu::with(['phongChieu' => fn ($q) => $q->withCount('ghes')])
            ->withCount(['ves as da_ban' => fn ($q) => $q->where('trang_thai', 'da_thanh_toan')])
            ->whereBetween('ngay_chieu', [$tuNgay, $denNgay])->get()->groupBy(fn ($suat) => $suat->phongChieu?->chi_nhanh_id);
        $baoCaoTheoRap = ChiNhanh::orderBy('ten_chi_nhanh')->get(['id','ten_chi_nhanh'])
            ->map(function ($rap) use ($lichTheoRap, $tuNgay, $denNgay) {
                $lich = $lichTheoRap->get($rap->id, collect());
                $sucChua = $lich->sum(fn ($suat) => $suat->phongChieu->ghes_count);

                return [
                    'rap' => $rap->ten_chi_nhanh,
                    'lap_day' => $sucChua ? 100 * $lich->sum('da_ban') / $sucChua : null,
                    ...app(\App\Services\DatBaoPhongService::class)->baoCao($rap->id, $tuNgay, $denNgay),
                ];
            });

        return view('staff.dashboard.chu', compact(
            'tongQuan',
            'doanhThuTheoChiNhanh',
            'doanhThuTheoPhim',
            'doanhThuTheoNgay',
            'doanhThuTheoThang',
            'doanhThuTheoNguon',
            'baoCaoTheoRap',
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

        $thongKeHoanTien = $thongKeService->tienChoHoanTra($chiNhanhId);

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
            'phanCas' => function ($query) use ($homNay, $chiNhanhId) {
                $query->where('chi_nhanh_id', $chiNhanhId)->whereDate('ngay_lam', $homNay)->orderBy('gio_bat_dau');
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

        $yeuCauChoDuyet = YeuCauCa::where('chi_nhanh_id', $chiNhanhId)->where('trang_thai', 'cho_duyet')->count();
        $donBaoPhong = DatBaoPhong::where('chi_nhanh_id', $chiNhanhId);
        $baoPhongChoDuyet = (clone $donBaoPhong)->where('trang_thai', 'cho_duyet')->count();
        $baoPhongCanDoiSoat = $donBaoPhong->whereHas('thanhToans', fn ($query) => $query->canDoiSoat())->count();
        $chotCaChoDuyet = PhanCa::where('chi_nhanh_id', $chiNhanhId)->whereHas('chotThuNgan', fn ($q) => $q->whereNull('xac_nhan_luc'))->count();
        $bayGio = now();
        $haiGioToi = $bayGio->copy()->addHours(2);
        $suCoAnhHuong = BaoTri::whereIn('trang_thai', ['moi', 'dang_xu_ly', 'da_sua'])
            ->whereHas('phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId)
                ->where(fn ($q) => $q
                    ->whereHas('datBaoPhongs', fn ($don) => $don->giuPhong()->whereBetween('bat_dau', [$bayGio, $haiGioToi]))
                    ->orWhereHas('suatChieus', fn ($suat) => $suat
                        ->whereBetween('ngay_chieu', [$bayGio->toDateString(), $haiGioToi->toDateString()])
                        ->where(fn ($q) => $q->where('ngay_chieu', '>', $bayGio->toDateString())->orWhere('gio_bat_dau', '>=', $bayGio->format('H:i:s')))
                        ->where(fn ($q) => $q->where('ngay_chieu', '<', $haiGioToi->toDateString())->orWhere('gio_bat_dau', '<=', $haiGioToi->format('H:i:s'))))))
            ->count();
        $soCaChuaBatDau = $nhanVienTreCa->sum(fn ($nv) => $nv->phanCas->count());
        $soNhanVienCoCa = $nhanViensHomNay->filter(fn ($nv) => $nv->phanCas->isNotEmpty())->count();
        $soNhanVienTrongCa = $nhanViensHomNay->filter(fn ($nv) => $nv->phanCas->contains(
            fn ($ca) => $ca->bat_dau_thuc_te && ! $ca->ket_thuc_thuc_te && $ca->trongKhungGio()
        ))->count();
        $hoatDongGanDay = NhatKyThaoTac::with('nguoiThucHien')->where('chi_nhanh_id', $chiNhanhId)
            ->latest('created_at')->orderByDesc('id')->limit(5)->get()->map(fn ($log) => [
                'thoi_gian' => $log->created_at, 'nguoi' => $log->nguoiThucHien?->ho_ten ?? 'Không còn tài khoản',
                'mo_ta' => $log->tom_tat, 'url' => route('staff.quanly.lichsu'), 'loai' => 'Thay đổi',
            ])->concat(NhatKyDangNhap::with('nhanVien')
                ->whereHas('nhanVien', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId))
                ->latest('created_at')->orderByDesc('id')->limit(5)->get()->map(fn ($log) => [
                    'thoi_gian' => $log->created_at, 'nguoi' => $log->nhanVien?->ho_ten ?? 'Không còn tài khoản',
                    'mo_ta' => ['thanh_cong' => 'Đăng nhập thành công', 'that_bai' => 'Đăng nhập thất bại', 'dang_xuat' => 'Đăng xuất'][$log->ket_qua] ?? 'Hoạt động truy cập',
                    'url' => route('staff.quanly.nhatky'), 'loai' => 'Truy cập',
                ]))->sortByDesc('thoi_gian')->take(5)->values();
        $vaiTros = $this->vaiTroVanHanh;

        return view('staff.dashboard.quan_ly', compact(
            'tongQuan',
            'donQuayChoThanhToan',
            'thongKeHoanTien',
            'veChuaSoatHomNay',
            'comboChoGiao',
            'baoLoiMoi',
            'baoLoiChoMoLai',
            'suatChieusHomNay',
            'nhanViensHomNay',
            'nhanVienTreCa',
            'yeuCauChoDuyet',
            'baoPhongChoDuyet',
            'baoPhongCanDoiSoat',
            'chotCaChoDuyet',
            'suCoAnhHuong',
            'soCaChuaBatDau',
            'soNhanVienCoCa',
            'soNhanVienTrongCa',
            'hoatDongGanDay',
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
        $baoCaoBaoPhong = app(\App\Services\DatBaoPhongService::class)->baoCao($chiNhanhId, $tuNgay, $denNgay);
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
            'baoCaoBaoPhong',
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
