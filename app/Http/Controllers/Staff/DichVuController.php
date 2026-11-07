<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Ve;
use App\Models\VeCombo;
use App\Services\ThongKeService;
use Illuminate\Http\Request;

class DichVuController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService)
    {
        $chiNhanhId = $this->chiNhanhNhanVien();
        $duLieuThongKe = $request->validate(['ngay_thong_ke' => 'nullable|date_format:Y-m-d']);
        $ngayThongKe = $duLieuThongKe['ngay_thong_ke'] ?? now()->toDateString();
        $nhanVien = auth('staff')->user();
        $thongKeCaNhan = $chiNhanhId
            ? $thongKeService->thongKeDichVu($nhanVien->id, $chiNhanhId, $ngayThongKe, $ngayThongKe)
            : null;
        $tuKhoa = $request->query('q');
        $trangThai = $request->query('trang_thai', 'chua_giao');

        $veCombos = VeCombo::with('comboDichVu', 've.user', 've.ghe', 've.suatChieu.phim', 've.suatChieu.phongChieu.chiNhanh')
            ->whereHas('ve', fn ($query) => $query->where('trang_thai', 'da_thanh_toan'))
            ->when($chiNhanhId, function ($query) use ($chiNhanhId) {
                $query->whereHas('ve.suatChieu.phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId));
            })
            ->when($trangThai === 'chua_giao', fn ($query) => $query->where('da_giao', false))
            ->when($trangThai === 'da_giao', fn ($query) => $query->where('da_giao', true))
            ->when($tuKhoa, function ($query) use ($tuKhoa) {
                $query->where(function ($q) use ($tuKhoa) {
                    $q->whereHas('comboDichVu', fn ($combo) => $combo->where('ten_combo', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve', fn ($ve) => $ve->where('ma_ve', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve', fn ($ve) => $ve->where('khach_email', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve', fn ($ve) => $ve->where('khach_so_dien_thoai', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve.user', function ($userQuery) use ($tuKhoa): void {
                            $userQuery->where('email', 'like', "%{$tuKhoa}%")
                                ->orWhere('so_dien_thoai', 'like', "%{$tuKhoa}%");
                        })
                        ->orWhereHas('ve.suatChieu.phim', fn ($phim) => $phim->where('ten_phim', 'like', "%{$tuKhoa}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('staff.dich_vu.danh_sach', compact('veCombos', 'tuKhoa', 'trangThai', 'ngayThongKe', 'thongKeCaNhan'));
    }

    public function traCuu(Request $request)
    {
        $chiNhanhId = $this->chiNhanhNhanVien();

        $request->validate([
            'ma_ve' => 'nullable|string|max:255',
        ]);

        $ve = null;

        if ($request->filled('ma_ve')) {
            $ve = Ve::with('user', 'ghe', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'veCombos.comboDichVu')
                ->where('trang_thai', 'da_thanh_toan')
                ->whereHas('veCombos')
                ->when($chiNhanhId, function ($query) use ($chiNhanhId): void {
                    $query->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $chiNhanhId));
                })
                ->where(function ($query) use ($request): void {
                    $query->where('ma_ve', $request->ma_ve)
                        ->orWhere('khach_email', $request->ma_ve)
                        ->orWhere('khach_so_dien_thoai', $request->ma_ve)
                        ->orWhereHas('user', function ($userQuery) use ($request): void {
                            $userQuery->where('email', $request->ma_ve)
                                ->orWhere('so_dien_thoai', $request->ma_ve);
                        });
                })
                ->latest()
                ->first();
        }

        return view('staff.dich_vu.tra_cuu', compact('ve'));
    }

    public function giao(VeCombo $veCombo)
    {
        $veCombo->load('ve.suatChieu.phongChieu');
        $this->kiemTraChiNhanh($veCombo->ve);

        if ($veCombo->ve->trang_thai !== 'da_thanh_toan') {
            return back()->withErrors(['loi' => 'Chi giao combo cho ve da thanh toan.']);
        }

        if ($veCombo->da_giao) {
            return back()->withErrors(['loi' => 'Combo nay da duoc danh dau giao truoc do.']);
        }

        $soDongCapNhat = VeCombo::whereKey($veCombo->id)
            ->where('da_giao', false)
            ->update([
            'da_giao' => true,
            'thoi_gian_giao' => now(),
            'giao_boi_id' => auth('staff')->id(),
        ]);

        if ($soDongCapNhat === 0) {
            return back()->withErrors(['loi' => 'Combo này đã được đánh dấu giao trước đó.']);
        }

        return back()->with('thongbao', 'Da xac nhan giao combo cho khach.');
    }

    private function chiNhanhNhanVien(): ?int
    {
        $nhanVien = auth('staff')->user();

        if ($nhanVien->vai_tro === 'admin') {
            return null;
        }

        if (! $nhanVien->chi_nhanh_id) {
            abort(403, 'Tài khoản chưa được phân công chi nhánh.');
        }

        return (int) $nhanVien->chi_nhanh_id;
    }

    private function kiemTraChiNhanh(Ve $ve): void
    {
        $chiNhanhId = $this->chiNhanhNhanVien();

        if (! $chiNhanhId) {
            return;
        }

        $ve->loadMissing('suatChieu.phongChieu');

        if ((int) $ve->suatChieu->phongChieu->chi_nhanh_id !== $chiNhanhId) {
            abort(403, 'Ban khong duoc xu ly combo ngoai chi nhanh cua minh.');
        }
    }
}
