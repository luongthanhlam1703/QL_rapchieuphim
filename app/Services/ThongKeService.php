<?php

namespace App\Services;

use App\Models\BaoTri;
use App\Models\ChiNhanh;
use App\Models\NhanVien;
use App\Models\Phim;
use App\Models\PhieuHoanTien;
use App\Models\ThanhToanOnline;
use App\Models\Ve;
use App\Models\VeCombo;
use App\Models\HoanTienTaiQuay;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ThongKeService
{
    public function tongQuan(?int $chiNhanhId = null, ?string $tuNgay = null, ?string $denNgay = null): array
    {
        $veQuery = $this->veQuery($chiNhanhId, $tuNgay, $denNgay);

        $veDaThanhToan = (clone $veQuery)->where('trang_thai', 'da_thanh_toan');

        return [
            'tong_ve' => (clone $veQuery)->count(),
            've_da_thanh_toan' => (clone $veDaThanhToan)->count(),
            've_da_huy' => (clone $veQuery)->where('trang_thai', 'da_huy')->count(),
            've_da_soat' => (clone $veDaThanhToan)->where('da_soat_ve', true)->count(),
            'doanh_thu' => (clone $veDaThanhToan)->sum('tong_tien'),
            'so_phim' => Phim::when($chiNhanhId, fn ($query) => $query
                ->whereHas('suatChieus.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId)))->count(),
            'so_chi_nhanh' => $chiNhanhId ? 1 : ChiNhanh::count(),
            'so_nhan_vien' => NhanVien::when($chiNhanhId, fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId))->count(),
            'nhan_vien_dang_lam' => NhanVien::when($chiNhanhId, fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId))
                ->where('trang_thai', 'dang_lam')
                ->count(),
        ];
    }

    public function doanhThuTheoChiNhanh(?string $tuNgay = null, ?string $denNgay = null)
    {
        return ChiNhanh::query()
            ->get()
            ->map(function (ChiNhanh $chiNhanh) use ($tuNgay, $denNgay) {
                $veQuery = Ve::where('trang_thai', 'da_thanh_toan')
                    ->whereHas('suatChieu.phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanh->id))
                    ->when($tuNgay, fn ($q) => $q->whereDate('created_at', '>=', $tuNgay))
                    ->when($denNgay, fn ($q) => $q->whereDate('created_at', '<=', $denNgay));

                return [
                    'ten_chi_nhanh' => $chiNhanh->ten_chi_nhanh,
                    've_da_ban' => (clone $veQuery)->count(),
                    'doanh_thu' => (clone $veQuery)->sum('tong_tien'),
                ];
            });
    }

    public function doanhThuTheoPhim(?int $chiNhanhId = null, ?string $tuNgay = null, ?string $denNgay = null)
    {
        return Phim::query()
            ->orderBy('ten_phim')
            ->get()
            ->map(function (Phim $phim) use ($chiNhanhId, $tuNgay, $denNgay) {
                $veQuery = Ve::where('trang_thai', 'da_thanh_toan')
                    ->whereHas('suatChieu', fn ($q) => $q->where('phim_id', $phim->id))
                    ->when($chiNhanhId, function ($query) use ($chiNhanhId) {
                        $query->whereHas('suatChieu.phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId));
                    })
                    ->when($tuNgay, fn ($q) => $q->whereDate('created_at', '>=', $tuNgay))
                    ->when($denNgay, fn ($q) => $q->whereDate('created_at', '<=', $denNgay));

                return [
                    'ten_phim' => $phim->ten_phim,
                    've_da_ban' => (clone $veQuery)->count(),
                    'doanh_thu' => (clone $veQuery)->sum('tong_tien'),
                ];
            })
            ->filter(fn ($dong) => $dong['ve_da_ban'] > 0 || $dong['doanh_thu'] > 0)
            ->values();
    }

    public function doanhThuTheoNgay(?int $chiNhanhId = null, ?string $tuNgay = null, ?string $denNgay = null)
    {
        return $this->veQuery($chiNhanhId, $tuNgay, $denNgay)
            ->where('trang_thai', 'da_thanh_toan')
            ->selectRaw('DATE(created_at) as ngay, COUNT(*) as ve_da_ban, SUM(tong_tien) as doanh_thu')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('ngay')
            ->get();
    }

    public function doanhThuTheoThang(?int $chiNhanhId = null, ?int $nam = null)
    {
        $nam ??= (int) now()->format('Y');
        $driver = DB::connection()->getDriverName();
        $thangExpression = $driver === 'sqlite'
            ? "CAST(strftime('%m', created_at) AS INTEGER)"
            : 'MONTH(created_at)';

        return $this->veQuery($chiNhanhId)
            ->where('trang_thai', 'da_thanh_toan')
            ->whereYear('created_at', $nam)
            ->selectRaw("{$thangExpression} as thang, COUNT(*) as ve_da_ban, SUM(tong_tien) as doanh_thu")
            ->groupByRaw($thangExpression)
            ->orderBy('thang')
            ->get()
            ->keyBy('thang');
    }

    public function doanhThuTheoNguon(?int $chiNhanhId = null, ?string $tuNgay = null, ?string $denNgay = null)
    {
        return $this->veQuery($chiNhanhId, $tuNgay, $denNgay)
            ->where('trang_thai', 'da_thanh_toan')
            ->select('nguon_dat', DB::raw('COUNT(*) as ve_da_ban'), DB::raw('SUM(tong_tien) as doanh_thu'))
            ->groupBy('nguon_dat')
            ->orderBy('nguon_dat')
            ->get();
    }

    public function tongGiamGia(?int $chiNhanhId = null, ?string $tuNgay = null, ?string $denNgay = null): int
    {
        $donHang = $this->veQuery($chiNhanhId, $tuNgay, $denNgay)
            ->where('trang_thai', 'da_thanh_toan')
            ->selectRaw('COALESCE(ma_dat_ve, ma_ve) as ma_don, nguon_dat, MAX(COALESCE(bill_tien_giam, 0)) as bill_tien_giam')
            ->groupByRaw('COALESCE(ma_dat_ve, ma_ve), nguon_dat')
            ->get();

        $tongGiamGia = (int) $donHang->sum(fn ($don) => (int) $don->bill_tien_giam);
        $donOnlineCanFallback = $donHang
            ->filter(fn ($don) => $don->nguon_dat === 'online' && (int) $don->bill_tien_giam <= 0 && $don->ma_don)
            ->pluck('ma_don')
            ->unique()
            ->values();

        if ($donOnlineCanFallback->isNotEmpty()) {
            $tongGiamGia += (int) ThanhToanOnline::whereIn('ma_don', $donOnlineCanFallback)
                ->whereIn('trang_thai', ['da_thanh_toan', 'thanh_cong'])
                ->sum('tien_giam');
        }

        return $tongGiamGia;
    }

    public function topCombo(?int $chiNhanhId = null, ?string $tuNgay = null, ?string $denNgay = null, int $gioiHan = 5)
    {
        return VeCombo::query()
            ->join('ve', 've_combo.ve_id', '=', 've.id')
            ->join('combo_dich_vu', 've_combo.combo_dich_vu_id', '=', 'combo_dich_vu.id')
            ->where('ve.trang_thai', 'da_thanh_toan')
            ->when($chiNhanhId, function ($query) use ($chiNhanhId) {
                $query->join('suat_chieu', 've.suat_chieu_id', '=', 'suat_chieu.id')
                    ->join('phong_chieu', 'suat_chieu.phong_chieu_id', '=', 'phong_chieu.id')
                    ->where('phong_chieu.chi_nhanh_id', $chiNhanhId);
            })
            ->when($tuNgay, fn ($query) => $query->whereDate('ve.created_at', '>=', Carbon::parse($tuNgay)->toDateString()))
            ->when($denNgay, fn ($query) => $query->whereDate('ve.created_at', '<=', Carbon::parse($denNgay)->toDateString()))
            ->select(
                'combo_dich_vu.ten_combo',
                DB::raw('SUM(ve_combo.so_luong) as tong_so_luong'),
                DB::raw('SUM(ve_combo.so_luong * ve_combo.don_gia) as doanh_thu')
            )
            ->groupBy('combo_dich_vu.id', 'combo_dich_vu.ten_combo')
            ->orderByDesc('tong_so_luong')
            ->limit($gioiHan)
            ->get();
    }

    public function tienChoHoanTra(?int $chiNhanhId = null, ?string $tuNgay = null, ?string $denNgay = null): array
    {
        $query = PhieuHoanTien::canXuLy()
            ->when($chiNhanhId !== null, fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId))
            ->when($tuNgay, fn ($q) => $q->whereDate('created_at', '>=', $tuNgay))
            ->when($denNgay, fn ($q) => $q->whereDate('created_at', '<=', $denNgay));

        return [
            'so_ve' => (clone $query)->count(),
            'so_tien' => (int) (clone $query)->sum('so_tien_hoan'),
        ];
    }

    public function thongKeBanVe(?int $nhanVienId, ?int $chiNhanhId, ?string $tuNgay, ?string $denNgay)
    {
        $query = $this->veQuery($chiNhanhId, $tuNgay, $denNgay)
            ->whereNotNull('ve.ban_boi_id')
            ->when($nhanVienId, fn ($query) => $query->where('ve.ban_boi_id', $nhanVienId));

        if ($nhanVienId) {
            return [
                'so_don' => (clone $query)->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)')),
                'so_ve' => (clone $query)->count(),
                'tong_tien' => (int) (clone $query)->where('ve.trang_thai', '!=', 'da_huy')->sum('tong_tien'),
                'so_don_da_thanh_toan' => (clone $query)->where('ve.trang_thai', 'da_thanh_toan')->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)')),
                'so_don_cho_thanh_toan' => (clone $query)->where('ve.trang_thai', 'cho_thanh_toan')->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)')),
            ];
        }

        return $query
            ->join('nhan_vien', 've.ban_boi_id', '=', 'nhan_vien.id')
            ->select(
                'nhan_vien.id as nhan_vien_id',
                'nhan_vien.ho_ten',
                DB::raw('COUNT(DISTINCT COALESCE(ve.ma_dat_ve, ve.ma_ve)) as so_don'),
                DB::raw('COUNT(*) as so_ve'),
                DB::raw("SUM(CASE WHEN ve.trang_thai <> 'da_huy' THEN ve.tong_tien ELSE 0 END) as tong_tien"),
                DB::raw("COUNT(DISTINCT CASE WHEN ve.trang_thai = 'da_thanh_toan' THEN COALESCE(ve.ma_dat_ve, ve.ma_ve) END) as so_don_da_thanh_toan"),
                DB::raw("COUNT(DISTINCT CASE WHEN ve.trang_thai = 'cho_thanh_toan' THEN COALESCE(ve.ma_dat_ve, ve.ma_ve) END) as so_don_cho_thanh_toan")
            )
            ->groupBy('nhan_vien.id', 'nhan_vien.ho_ten')
            ->orderBy('nhan_vien.ho_ten')
            ->get();
    }

    public function thongKeThuNgan(?int $nhanVienId, ?int $chiNhanhId, ?string $tuNgay, ?string $denNgay)
    {
        $query = $this->veQuery($chiNhanhId)
            ->whereNotNull('ve.thu_boi_id')
            ->where(fn ($query) => $query->where('ve.trang_thai', 'da_thanh_toan')->orWhereHas('hoanTien'))
            ->when($nhanVienId, fn ($query) => $query->where('ve.thu_boi_id', $nhanVienId))
            ->when($tuNgay, fn ($query) => $query->whereDate('ve.thu_luc', '>=', Carbon::parse($tuNgay)->toDateString()))
            ->when($denNgay, fn ($query) => $query->whereDate('ve.thu_luc', '<=', Carbon::parse($denNgay)->toDateString()));

        if ($nhanVienId) {
            $hoan = (int) HoanTienTaiQuay::where('nhan_vien_id', $nhanVienId)
                ->when($chiNhanhId, fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
                ->when($tuNgay, fn ($query) => $query->whereDate('created_at', '>=', Carbon::parse($tuNgay)->toDateString()))
                ->when($denNgay, fn ($query) => $query->whereDate('created_at', '<=', Carbon::parse($denNgay)->toDateString()))->sum('so_tien');
            $gross = (int) (clone $query)->sum('tong_tien');
            return [
                'so_don_da_xac_nhan' => (clone $query)->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)')),
                'so_ve' => (clone $query)->count(),
                'tien_da_thu' => $gross, 'tien_da_hoan' => $hoan, 'tien_thuan' => $gross - $hoan,
            ];
        }

        return $query
            ->join('nhan_vien', 've.thu_boi_id', '=', 'nhan_vien.id')
            ->select(
                'nhan_vien.id as nhan_vien_id',
                'nhan_vien.ho_ten',
                DB::raw('COUNT(DISTINCT COALESCE(ve.ma_dat_ve, ve.ma_ve)) as so_don_da_xac_nhan'),
                DB::raw('COUNT(*) as so_ve'),
                DB::raw('SUM(ve.tong_tien) as tien_da_thu')
            )
            ->groupBy('nhan_vien.id', 'nhan_vien.ho_ten')
            ->orderBy('nhan_vien.ho_ten')
            ->get();
    }

    public function thongKeSoatVe(?int $nhanVienId, ?int $chiNhanhId, ?string $tuNgay, ?string $denNgay)
    {
        $query = $this->veQuery($chiNhanhId)
            ->whereNotNull('ve.soat_boi_id')
            ->when($nhanVienId, fn ($query) => $query->where('ve.soat_boi_id', $nhanVienId))
            ->when($tuNgay, fn ($query) => $query->whereDate('ve.soat_luc', '>=', Carbon::parse($tuNgay)->toDateString()))
            ->when($denNgay, fn ($query) => $query->whereDate('ve.soat_luc', '<=', Carbon::parse($denNgay)->toDateString()));

        if ($nhanVienId) {
            return [
                'so_ve_da_soat' => (clone $query)->count(),
            ];
        }

        return $query
            ->join('nhan_vien', 've.soat_boi_id', '=', 'nhan_vien.id')
            ->select(
                'nhan_vien.id as nhan_vien_id',
                'nhan_vien.ho_ten',
                DB::raw('COUNT(*) as so_ve_da_soat')
            )
            ->groupBy('nhan_vien.id', 'nhan_vien.ho_ten')
            ->orderBy('nhan_vien.ho_ten')
            ->get();
    }

    public function thongKeDichVu(?int $nhanVienId, ?int $chiNhanhId, ?string $tuNgay, ?string $denNgay)
    {
        $query = VeCombo::query()
            ->where('ve_combo.da_giao', true)
            ->whereNotNull('ve_combo.giao_boi_id')
            ->when($nhanVienId, fn ($query) => $query->where('ve_combo.giao_boi_id', $nhanVienId))
            ->when($chiNhanhId, function ($query) use ($chiNhanhId): void {
                $query->whereHas('ve.suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId));
            })
            ->when($tuNgay, fn ($query) => $query->whereDate('ve_combo.thoi_gian_giao', '>=', Carbon::parse($tuNgay)->toDateString()))
            ->when($denNgay, fn ($query) => $query->whereDate('ve_combo.thoi_gian_giao', '<=', Carbon::parse($denNgay)->toDateString()));

        if ($nhanVienId) {
            return [
                'so_dong_combo' => (clone $query)->count(),
                'so_phan' => (int) (clone $query)->sum('so_luong'),
                'gia_tri' => (int) (clone $query)->selectRaw('COALESCE(SUM(so_luong * don_gia), 0) as gia_tri')->value('gia_tri'),
            ];
        }

        return $query
            ->join('nhan_vien', 've_combo.giao_boi_id', '=', 'nhan_vien.id')
            ->select(
                'nhan_vien.id as nhan_vien_id',
                'nhan_vien.ho_ten',
                DB::raw('COUNT(*) as so_dong_combo'),
                DB::raw('SUM(ve_combo.so_luong) as so_phan'),
                DB::raw('SUM(ve_combo.so_luong * ve_combo.don_gia) as gia_tri')
            )
            ->groupBy('nhan_vien.id', 'nhan_vien.ho_ten')
            ->orderBy('nhan_vien.ho_ten')
            ->get();
    }

    public function thongKeKyThuat(?int $nhanVienId, ?int $chiNhanhId, ?string $tuNgay, ?string $denNgay)
    {
        $baoLoiQuery = BaoTri::query()
            ->whereNotNull('bao_tri.nhan_vien_bao_id')
            ->when($nhanVienId, fn ($query) => $query->where('bao_tri.nhan_vien_bao_id', $nhanVienId))
            ->when($chiNhanhId, function ($query) use ($chiNhanhId): void {
                $query->whereHas('phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId));
            })
            ->when($tuNgay, fn ($query) => $query->whereDate('bao_tri.thoi_gian_bao', '>=', Carbon::parse($tuNgay)->toDateString()))
            ->when($denNgay, fn ($query) => $query->whereDate('bao_tri.thoi_gian_bao', '<=', Carbon::parse($denNgay)->toDateString()));

        $daSuaQuery = BaoTri::query()
            ->whereIn('bao_tri.trang_thai', ['da_sua', 'hoan_tat'])
            ->whereNotNull('bao_tri.nhan_vien_xu_ly_id')
            ->when($nhanVienId, fn ($query) => $query->where('bao_tri.nhan_vien_xu_ly_id', $nhanVienId))
            ->when($chiNhanhId, function ($query) use ($chiNhanhId): void {
                $query->whereHas('phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId));
            })
            ->when($tuNgay, fn ($query) => $query->whereDate('bao_tri.thoi_gian_hoan_tat', '>=', Carbon::parse($tuNgay)->toDateString()))
            ->when($denNgay, fn ($query) => $query->whereDate('bao_tri.thoi_gian_hoan_tat', '<=', Carbon::parse($denNgay)->toDateString()));

        if ($nhanVienId) {
            return [
                'so_bao_loi' => (clone $baoLoiQuery)->count(),
                'so_da_sua' => (clone $daSuaQuery)->count(),
            ];
        }

        $baoLoiTheoNhanVien = (clone $baoLoiQuery)
            ->join('nhan_vien', 'bao_tri.nhan_vien_bao_id', '=', 'nhan_vien.id')
            ->select('nhan_vien.id as nhan_vien_id', 'nhan_vien.ho_ten', DB::raw('COUNT(*) as so_bao_loi'))
            ->groupBy('nhan_vien.id', 'nhan_vien.ho_ten')
            ->get()
            ->keyBy('nhan_vien_id');

        $daSuaTheoNhanVien = (clone $daSuaQuery)
            ->join('nhan_vien', 'bao_tri.nhan_vien_xu_ly_id', '=', 'nhan_vien.id')
            ->select('nhan_vien.id as nhan_vien_id', 'nhan_vien.ho_ten', DB::raw('COUNT(*) as so_da_sua'))
            ->groupBy('nhan_vien.id', 'nhan_vien.ho_ten')
            ->get()
            ->keyBy('nhan_vien_id');

        return $baoLoiTheoNhanVien
            ->keys()
            ->merge($daSuaTheoNhanVien->keys())
            ->unique()
            ->map(function ($nhanVienId) use ($baoLoiTheoNhanVien, $daSuaTheoNhanVien) {
                $baoLoi = $baoLoiTheoNhanVien->get($nhanVienId);
                $daSua = $daSuaTheoNhanVien->get($nhanVienId);

                return (object) [
                    'nhan_vien_id' => $nhanVienId,
                    'ho_ten' => $baoLoi?->ho_ten ?? $daSua?->ho_ten,
                    'so_bao_loi' => (int) ($baoLoi?->so_bao_loi ?? 0),
                    'so_da_sua' => (int) ($daSua?->so_da_sua ?? 0),
                ];
            })
            ->sortBy('ho_ten')
            ->values();
    }

    public function khoangNgayMacDinh(?string $tuNgay = null, ?string $denNgay = null): array
    {
        return [
            $tuNgay ?: now()->subDays(30)->toDateString(),
            $denNgay ?: now()->toDateString(),
        ];
    }

    private function veQuery(?int $chiNhanhId = null, ?string $tuNgay = null, ?string $denNgay = null)
    {
        return Ve::query()
            ->when($chiNhanhId, function ($query) use ($chiNhanhId) {
                $query->whereHas('suatChieu.phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId));
            })
            ->when($tuNgay, fn ($query) => $query->whereDate('ve.created_at', '>=', Carbon::parse($tuNgay)->toDateString()))
            ->when($denNgay, fn ($query) => $query->whereDate('ve.created_at', '<=', Carbon::parse($denNgay)->toDateString()));
    }
}
