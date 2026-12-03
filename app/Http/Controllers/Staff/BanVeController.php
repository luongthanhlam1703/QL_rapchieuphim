<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ComboDichVu;
use App\Models\Ghe;
use App\Models\SuatChieu;
use App\Models\User;
use App\Models\Ve;
use App\Models\VeCombo;
use App\Models\VeGiamGia;
use App\Services\GiamGiaService;
use App\Services\SuatChieuKhaDungService;
use App\Services\ThongKeService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BanVeController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService, SuatChieuKhaDungService $khaDungService)
    {
        $nhanVien = auth('staff')->user();
        $this->kiemTraNhanVienCoChiNhanh();
        app(\App\Services\HuyVeService::class)->chotHuyHetHan();

        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', 'in:ban_ve,da_tao'],
            'ngay' => ['nullable', 'date_format:Y-m-d'],
            'ngay_thong_ke' => ['nullable', 'date_format:Y-m-d'],
            'trang_thai' => ['nullable', 'in:cho_thanh_toan,da_thanh_toan,da_huy'],
            'con_ghe' => ['nullable', 'boolean'],
        ]);

        $tuKhoa = trim((string) ($data['q'] ?? ''));
        $tab = ($data['tab'] ?? 'ban_ve') === 'da_tao' ? 'da_tao' : 'ban_ve';
        $ngayDangChon = $data['ngay'] ?? now()->toDateString();
        $ngayThongKe = $data['ngay_thong_ke'] ?? now()->toDateString();
        $trangThaiDon = $data['trang_thai'] ?? 'cho_thanh_toan';

        $thongKeCaNhan = $thongKeService->thongKeBanVe($nhanVien->id, $nhanVien->chi_nhanh_id, $ngayThongKe, $ngayThongKe);
        $donTaiChiNhanh = fn () => Ve::query()
            ->where('nguon_dat', 'truc_tiep')
            ->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $nhanVien->chi_nhanh_id));

        $soDonChoThu = $donTaiChiNhanh()->where('trang_thai', 'cho_thanh_toan')
            ->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)'));
        $soDonDaThu = $donTaiChiNhanh()->where('trang_thai', 'da_thanh_toan')
            ->count(DB::raw('DISTINCT COALESCE(ma_dat_ve, ma_ve)'));

        if ($tab === 'da_tao') {
            $veDonHang = $this->layDonHangDaTao($nhanVien->chi_nhanh_id, $trangThaiDon, $tuKhoa);

            return view('staff.ban_ve.danh_sach_suat', compact(
                'veDonHang',
                'tuKhoa',
                'tab',
                'soDonChoThu',
                'soDonDaThu',
                'ngayThongKe',
                'thongKeCaNhan',
                'ngayDangChon',
                'trangThaiDon'
            ));
        }

        $suatChieus = SuatChieu::with('phim', 'phongChieu.chiNhanh')
            ->whereDate('ngay_chieu', $ngayDangChon)
            ->whereHas('phongChieu', fn ($query) => $query
                ->where('chi_nhanh_id', $nhanVien->chi_nhanh_id)
                ->where('trang_thai', 'hoat_dong'))
            ->whereHas('phongChieu.chiNhanh', fn ($query) => $query->where('trang_thai', 'hoat_dong'))
            ->when($tuKhoa !== '', fn ($query) => $query->whereHas('phim', fn ($q) => $q->where('ten_phim', 'like', "%{$tuKhoa}%")))
            ->orderBy('gio_bat_dau')
            ->get();

        $sucChuaTheoPhong = Ghe::query()
            ->whereIn('phong_chieu_id', $suatChieus->pluck('phong_chieu_id')->unique())
            ->select('phong_chieu_id', DB::raw('count(*) as total'))
            ->groupBy('phong_chieu_id')
            ->pluck('total', 'phong_chieu_id');

        $gheDaDatTheoSuat = Ve::query()
            ->whereIn('suat_chieu_id', $suatChieus->pluck('id'))
            ->whereIn('trang_thai', ['cho_thanh_toan', 'da_thanh_toan'])
            ->select('suat_chieu_id', DB::raw('count(distinct ghe_id) as total'))
            ->groupBy('suat_chieu_id')
            ->pluck('total', 'suat_chieu_id');

        $suatChieus->each(function (SuatChieu $suat) use ($sucChuaTheoPhong, $gheDaDatTheoSuat, $khaDungService) {
            $sucChua = (int) ($sucChuaTheoPhong[$suat->phong_chieu_id] ?? $suat->phongChieu->suc_chua ?? 0);
            $daDat = (int) ($gheDaDatTheoSuat[$suat->id] ?? 0);
            $conTrong = max(0, $sucChua - $daDat);
            $lyDo = $khaDungService->lyDoKhongTheBanTrucTiep($suat);

            $suat->setAttribute('suc_chua_thuc_te', $sucChua);
            $suat->setAttribute('so_ghe_con_trong', $conTrong);
            $suat->setAttribute('ly_do_khoa_ban', $lyDo);
            $suat->setAttribute('da_het_ghe', $sucChua > 0 && $conTrong <= 0);
        });

        if ($request->boolean('con_ghe')) {
            $suatChieus = $suatChieus->filter(fn ($suat) => ! $suat->ly_do_khoa_ban && $suat->so_ghe_con_trong > 0);
        }
        $suatTheoPhim = $suatChieus->groupBy('phim_id');
        $chiNhanh = $suatChieus->first()?->phongChieu?->chiNhanh ?: $nhanVien->chiNhanh;

        return view('staff.ban_ve.danh_sach_suat', compact(
            'suatChieus',
            'suatTheoPhim',
            'chiNhanh',
            'tuKhoa',
            'tab',
            'soDonChoThu',
            'soDonDaThu',
            'ngayThongKe',
            'thongKeCaNhan',
            'ngayDangChon',
            'trangThaiDon'
        ));
    }

    public function chonGhe(SuatChieu $suatChieu)
    {
        $this->kiemTraChiNhanh($suatChieu);
        app(\App\Services\HuyVeService::class)->chotHuyHetHan();
        if ($lyDo = app(SuatChieuKhaDungService::class)->lyDoKhongTheBanTrucTiep($suatChieu)) {
            return redirect()->route('staff.banve.index')->withErrors(['loi' => $lyDo]);
        }

        $suatChieu->load('phim', 'phongChieu.chiNhanh', 'phongChieu.ghes');
        $comboDichVus = ComboDichVu::where('con_ban', true)->orderBy('ten_combo')->get();
        $maGiamGias = VeGiamGia::where('dang_hoat_dong', true)
            ->where(fn ($query) => $query->whereNull('bat_dau_luc')->orWhere('bat_dau_luc', '<=', now()))
            ->where(fn ($query) => $query->whereNull('ket_thuc_luc')->orWhere('ket_thuc_luc', '>=', now()))
            ->where(fn ($query) => $query->whereNull('so_luong')->orWhereColumn('so_luong_da_dung', '<', 'so_luong'))
            ->orderBy('ma_giam_gia')
            ->get(['ma_giam_gia', 'ten_chuong_trinh', 'loai_giam', 'gia_tri_giam', 'giam_toi_da', 'don_hang_toi_thieu', 'hang_khach_hang_id', 'doi_tuong']);

        $gheDaDat = $suatChieu->ves()
            ->whereIn('trang_thai', ['cho_thanh_toan', 'da_thanh_toan'])
            ->pluck('ghe_id')
            ->toArray();

        return view('staff.ban_ve.chon_ghe', compact('suatChieu', 'comboDichVus', 'gheDaDat', 'maGiamGias'));
    }

    public function traCuuKhach(Request $request, GiamGiaService $giamGiaService)
    {
        $this->kiemTraNhanVienCoChiNhanh();

        $data = $request->validate([
            'sdt' => ['required', 'string', 'max:20'],
        ]);

        $khachHang = User::where('so_dien_thoai', trim($data['sdt']))->first();

        if (! $khachHang) {
            return response()->json([
                'tim_thay' => false,
                'thong_bao' => 'Khách chưa có tài khoản',
            ]);
        }

        return response()->json(array_merge([
            'tim_thay' => true,
            'ten' => $khachHang->name,
            'hang_khach_hang_id' => $khachHang->hangKhachHangHienTai()?->id,
        ], $giamGiaService->thongTinUuDaiDauThang($khachHang)));
    }

    public function luu(Request $request, SuatChieu $suatChieu)
    {
        $this->kiemTraChiNhanh($suatChieu);
        app(\App\Services\HuyVeService::class)->chotHuyHetHan();
        if ($lyDo = app(SuatChieuKhaDungService::class)->lyDoKhongTheBanTrucTiep($suatChieu)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $lyDo, 'errors' => ['loi' => [$lyDo]]], 422);
            }
            return back()->withErrors(['loi' => $lyDo]);
        }

        $request->validate([
            'ghe_ids' => 'required|array|min:1',
            'ghe_ids.*' => 'exists:ghe,id',
            'so_dien_thoai_khach' => 'nullable|string|max:20',
            'ten_khach_hang' => 'nullable|string|max:100',
            'ma_giam_gia' => 'nullable|string|max:60',
            'combo_so_luong' => 'nullable|array',
            'combo_so_luong.*' => 'nullable|integer|min:0|max:20',
        ]);

        $gheIds = collect($request->ghe_ids)->unique()->values();
        $soDienThoaiKhach = $request->filled('so_dien_thoai_khach')
            ? trim($request->input('so_dien_thoai_khach'))
            : null;
        $khachHang = $soDienThoaiKhach
            ? User::where('so_dien_thoai', $soDienThoaiKhach)->first()
            : null;
        $tenKhachHang = trim((string) $request->input('ten_khach_hang', '')) ?: $khachHang?->name;
        $maGiamGia = strtoupper(trim((string) $request->input('ma_giam_gia', '')));
        $comboSoLuong = collect($request->input('combo_so_luong', []))
            ->map(fn ($soLuong) => (int) $soLuong)
            ->filter(fn ($soLuong) => $soLuong > 0);
        $veList = [];
        $ketQuaGiamGia = null;
        $tongTienGoc = 0;

        try {
            DB::transaction(function () use ($gheIds, $suatChieu, $comboSoLuong, $soDienThoaiKhach, $khachHang, $tenKhachHang, $maGiamGia, &$veList, &$ketQuaGiamGia, &$tongTienGoc) {
                foreach ($gheIds as $gheId) {
                    $ghe = Ghe::where('phong_chieu_id', $suatChieu->phong_chieu_id)->findOrFail($gheId);

                    $daDat = Ve::where('suat_chieu_id', $suatChieu->id)
                        ->where('ghe_id', $ghe->id)
                        ->whereIn('trang_thai', ['cho_thanh_toan', 'da_thanh_toan'])
                        ->lockForUpdate()
                        ->exists();

                    if ($daDat) {
                        throw new \Exception('Ghế ' . $ghe->ky_hieu_ghe . ' đã được giữ hoặc đã thanh toán.');
                    }

                    $veList[] = Ve::create([
                        'user_id' => $khachHang?->id,
                        'so_dien_thoai_khach' => $soDienThoaiKhach,
                        'suat_chieu_id' => $suatChieu->id,
                        'ghe_id' => $ghe->id,
                        'ma_ve' => strtoupper(Str::random(10)),
                        'tong_tien' => $this->tinhTienGhe($suatChieu, $ghe),
                        'trang_thai' => 'cho_thanh_toan',
                        'nguon_dat' => 'truc_tiep',
                        'loai_khach' => $khachHang ? 'khach_hang' : 'truc_tiep',
                        'khach_ten' => $tenKhachHang,
                        'khach_email' => $khachHang?->email,
                        'khach_so_dien_thoai' => $khachHang?->so_dien_thoai,
                        'da_soat_ve' => false,
                        'ban_boi_id' => auth('staff')->id(),
                    ]);
                }

                if ($comboSoLuong->isNotEmpty() && ! empty($veList)) {
                    $veGanCombo = $veList[0];
                    $comboTongTien = 0;
                    $combos = ComboDichVu::whereIn('id', $comboSoLuong->keys())
                        ->where('con_ban', true)
                        ->get()
                        ->keyBy('id');

                    foreach ($comboSoLuong as $comboId => $soLuong) {
                        if (! $combos->has($comboId)) {
                            continue;
                        }

                        $combo = $combos->get($comboId);
                        $comboTongTien += $combo->gia * $soLuong;

                        VeCombo::create([
                            've_id' => $veGanCombo->id,
                            'combo_dich_vu_id' => $combo->id,
                            'so_luong' => $soLuong,
                            'don_gia' => $combo->gia,
                        ]);
                    }

                    if ($comboTongTien > 0) {
                        $veGanCombo->update(['tong_tien' => $veGanCombo->tong_tien + $comboTongTien]);
                    }
                }

                $tongTienGoc = (int) collect($veList)->sum('tong_tien');
                $ketQuaGiamGia = app(GiamGiaService::class)->tinhTongGiamGia($khachHang, $maGiamGia, $tongTienGoc, 'truc_tiep');

                if ($ketQuaGiamGia['loi']) {
                    throw new \Exception($ketQuaGiamGia['loi']);
                }

                if ($ketQuaGiamGia['tien_giam'] > 0) {
                    $giamConLai = (int) $ketQuaGiamGia['tien_giam'];

                    foreach ($veList as $ve) {
                        if ($giamConLai <= 0) {
                            break;
                        }

                        $giamTrenVe = min((int) $ve->tong_tien, $giamConLai);
                        $ve->update(['tong_tien' => (int) $ve->tong_tien - $giamTrenVe]);
                        $giamConLai -= $giamTrenVe;
                    }
                }
            });
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'errors' => ['loi' => [$e->getMessage()]]], 422);
            }
            return back()->withInput()->withErrors(['loi' => $e->getMessage()]);
        }

        $this->capNhatThongTinBillTrucTiep(
            $veList,
            $khachHang,
            $soDienThoaiKhach,
            'cho_thanh_toan',
            $tongTienGoc,
            (int) ($ketQuaGiamGia['tien_giam'] ?? 0)
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã tạo đơn hàng. Đưa khách ra quầy thu ngân và đọc mã đơn để thanh toán.',
                'receipt_url' => route('staff.banve.chitiet', ['ve' => $veList[0]->id, 'modal' => 1]),
            ], 201);
        }

        return redirect()
            ->route('staff.banve.chitiet', $veList[0])
            ->with('thongbao', 'Đã tạo đơn hàng. Đưa khách ra quầy thu ngân và đọc mã đơn để thanh toán.');
    }

    public function chiTiet(Ve $ve)
    {
        $this->kiemTraChiNhanh($ve->suatChieu);
        $ve->load('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh');
        $maDon = $ve->ma_dat_ve ?: $ve->ma_ve;
        $veList = Ve::with('ghe', 'veCombos.comboDichVu', 'suatChieu.phim', 'suatChieu.phongChieu')
            ->where(fn ($query) => $ve->ma_dat_ve
                ? $query->where('ma_dat_ve', $maDon)
                : $query->where('id', $ve->id))
            ->where('nguon_dat', 'truc_tiep')
            ->orderBy('id')
            ->get();

        if ($veList->isEmpty()) {
            $veList = collect([$ve->load('ghe', 'veCombos.comboDichVu')]);
        }

        return view('staff.ban_ve.chi_tiet', compact('ve', 'veList', 'maDon'));
    }

    public function huy(Ve $ve)
    {
        $this->kiemTraChiNhanh($ve->suatChieu);
        $nhanVien = auth('staff')->user();

        if ($ve->nguon_dat !== 'truc_tiep' || $ve->trang_thai !== 'cho_thanh_toan' || (int) $ve->ban_boi_id !== (int) $nhanVien->id) {
            abort(403, 'Bạn chỉ được hủy đơn trực tiếp đang chờ thu ngân do chính mình tạo.');
        }

        $updated = DB::transaction(function () use ($ve, $nhanVien) {
            $query = Ve::where('nguon_dat', 'truc_tiep')
                ->where('trang_thai', 'cho_thanh_toan')
                ->where('ban_boi_id', $nhanVien->id)
                ->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $nhanVien->chi_nhanh_id));

            if ($ve->ma_dat_ve) {
                $query->where('ma_dat_ve', $ve->ma_dat_ve);
            } else {
                $query->where('id', $ve->id);
            }

            return $query->update([
                'trang_thai' => 'da_huy',
                'ly_do_huy' => 'Nhân viên bán vé hủy đơn chưa thu tiền',
                'huy_boi' => $nhanVien->ho_ten,
                'huy_luc' => now(),
                'updated_at' => now(),
            ]);
        });

        if ($updated < 1) {
            return back()->withErrors(['loi' => 'Đơn này đã được xử lý, không thể hủy lại.']);
        }

        return redirect()
            ->route('staff.banve.index', ['tab' => 'da_tao', 'trang_thai' => 'da_huy'])
            ->with('thongbao', 'Đã hủy đơn và trả ghế về sơ đồ.');
    }

    private function layDonHangDaTao(int $chiNhanhId, string $trangThaiDon, string $tuKhoa): Collection
    {
        $baseQuery = Ve::query()
            ->where('nguon_dat', 'truc_tiep')
            ->where('trang_thai', $trangThaiDon)
            ->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId));

        if ($tuKhoa !== '') {
            $maDonPhuHop = (clone $baseQuery)
                ->where(function ($q) use ($tuKhoa) {
                    $q->where('ma_dat_ve', 'like', "%{$tuKhoa}%")
                        ->orWhere('ma_ve', 'like', "%{$tuKhoa}%")
                        ->orWhere('so_dien_thoai_khach', 'like', "%{$tuKhoa}%")
                        ->orWhere('khach_so_dien_thoai', 'like', "%{$tuKhoa}%")
                        ->orWhereHas('suatChieu.phim', fn ($phim) => $phim->where('ten_phim', 'like', "%{$tuKhoa}%"));
                })
                ->selectRaw('COALESCE(ma_dat_ve, ma_ve) as ma_don')
                ->distinct()
                ->pluck('ma_don');

            if ($maDonPhuHop->isEmpty()) {
                return collect();
            }

            $baseQuery->whereIn(DB::raw('COALESCE(ma_dat_ve, ma_ve)'), $maDonPhuHop);
        }

        $veList = $baseQuery
            ->with('suatChieu.phim', 'suatChieu.phongChieu', 'ghe', 'veCombos.comboDichVu', 'user')
            ->latest()
            ->get();

        return $veList
            ->groupBy(fn (Ve $ve) => $ve->ma_dat_ve ?: $ve->ma_ve)
            ->map(function (Collection $items, string $maDon) {
                $daiDien = $items->sortBy('id')->first();
                $tongGoc = (int) ($daiDien->bill_tien_ve ?? 0) + (int) ($daiDien->bill_tien_combo ?? 0);
                $tongSauGiam = (int) ($daiDien->bill_tong_tien ?? $items->sum('tong_tien'));
                $tienGiam = (int) ($daiDien->bill_tien_giam ?? max(0, $tongGoc - $tongSauGiam));

                return [
                    'ma_don' => $maDon,
                    've' => $daiDien,
                    'items' => $items->sortBy('id')->values(),
                    'ghe' => $items->pluck('ghe.ky_hieu_ghe')->filter()->values()->join(', '),
                    'tong_tien' => $tongSauGiam,
                    'tien_giam' => $tienGiam,
                    'cho_lau' => $daiDien->trang_thai === 'cho_thanh_toan' && $daiDien->created_at && $daiDien->created_at->lt(now()->subMinutes(10)),
                ];
            })
            ->sortByDesc(fn ($don) => $don['ve']->created_at)
            ->values();
    }

    private function kiemTraNhanVienCoChiNhanh(): void
    {
        $nhanVien = auth('staff')->user();

        if (! $nhanVien->chi_nhanh_id) {
            abort(403, 'Tài khoản chưa được phân công chi nhánh.');
        }
    }

    private function kiemTraChiNhanh(SuatChieu $suatChieu): void
    {
        $this->kiemTraNhanVienCoChiNhanh();
        $nhanVien = auth('staff')->user();
        $suatChieu->loadMissing('phongChieu');

        if ((int) $suatChieu->phongChieu->chi_nhanh_id !== (int) $nhanVien->chi_nhanh_id) {
            abort(403, 'Bạn không được thao tác suất chiếu ngoài chi nhánh của mình.');
        }
    }

    private function tinhTienGhe(SuatChieu $suatChieu, Ghe $ghe): int
    {
        if ($ghe->loai_ghe === 'doi') {
            return (int) ($suatChieu->gia_ve_doi ?: ((int) $suatChieu->gia_ve_goc * 2)) + (int) $ghe->gia_them;
        }

        return (int) $suatChieu->gia_ve_goc + (int) $ghe->gia_them;
    }

    private function capNhatThongTinBillTrucTiep(
        array $veList,
        ?User $khachHang,
        ?string $soDienThoaiKhach,
        string $trangThaiThanhToan,
        int $tongTienGoc,
        int $tienGiam
    ): void {
        if (empty($veList)) {
            return;
        }

        $veIds = collect($veList)->pluck('id')->values();
        $veDayDu = Ve::with('suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'veCombos.comboDichVu')
            ->whereIn('id', $veIds)
            ->get();

        if ($veDayDu->isEmpty()) {
            return;
        }

        $veDauTien = $veDayDu->first();
        $maDatVe = $veDauTien->ma_dat_ve ?: 'CV' . str_pad($veDauTien->id, 6, '0', STR_PAD_LEFT);
        $suatChieu = $veDauTien->suatChieu;
        $phongChieu = $suatChieu?->phongChieu;
        $chiNhanh = $phongChieu?->chiNhanh;
        $comboLines = $veDayDu->flatMap(fn ($ve) => $ve->veCombos ?? collect());
        $tongCombo = (int) $comboLines->sum(fn ($veCombo) => (int) $veCombo->don_gia * (int) $veCombo->so_luong);
        $tongSauGiam = (int) $veDayDu->sum('tong_tien');

        Ve::whereIn('id', $veIds)->update([
            'ma_dat_ve' => $maDatVe,
            'loai_khach' => $khachHang ? 'khach_hang' : 'truc_tiep',
            'khach_ten' => $veDauTien->khach_ten ?: $khachHang?->name,
            'khach_email' => $khachHang?->email,
            'khach_so_dien_thoai' => $khachHang?->so_dien_thoai,
            'bill_ten_rap' => $chiNhanh?->ten_chi_nhanh,
            'bill_dia_chi_rap' => $chiNhanh?->dia_chi,
            'bill_hotline_rap' => $chiNhanh?->so_dien_thoai,
            'bill_ten_khach' => $veDauTien->khach_ten ?: $khachHang?->name ?: 'Khách tại quầy',
            'bill_email' => $khachHang?->email,
            'bill_sdt' => $khachHang?->so_dien_thoai ?: $soDienThoaiKhach,
            'bill_ten_phim' => $suatChieu?->phim?->ten_phim,
            'bill_ngay_chieu' => $suatChieu?->ngay_chieu,
            'bill_gio_chieu' => $suatChieu?->gio_bat_dau,
            'bill_phong_chieu' => $phongChieu?->ten_phong,
            'bill_ghe_ngoi' => $veDayDu->pluck('ghe.ky_hieu_ghe')->filter()->join(', '),
            'bill_loai_ve' => ($suatChieu?->dinh_dang ?: '2D') . ' - ' . $veDayDu->count() . ' vé',
            'bill_tien_ve' => max(0, $tongTienGoc - $tongCombo),
            'bill_tien_combo' => $tongCombo,
            'bill_tien_giam' => $tienGiam,
            'bill_tong_tien' => $tongSauGiam,
            'bill_phuong_thuc' => 'Tại quầy',
            'bill_trang_thai_thanh_toan' => $trangThaiThanhToan === 'da_thanh_toan' ? 'Đã thanh toán' : 'Chờ thanh toán',
            'bill_ngay_giao_dich' => $trangThaiThanhToan === 'da_thanh_toan' ? now() : null,
        ]);
    }
}
