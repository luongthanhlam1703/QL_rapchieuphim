<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Ve;
use App\Models\VeCombo;
use App\Services\ThongKeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DichVuController extends Controller
{
    public function index(Request $request, ThongKeService $thongKeService)
    {
        $chiNhanhId = $this->chiNhanhNhanVien();
        $duLieuThongKe = $request->validate([
            'ngay_thong_ke' => 'nullable|date_format:Y-m-d',
            'q' => 'nullable|string|max:255',
            'trang_thai' => ['nullable', \Illuminate\Validation\Rule::in(['chua_giao', 'da_giao', 'tat_ca', ...array_keys(VeCombo::TRANG_THAI_CHUAN_BI)])],
        ]);
        $ngayThongKe = $duLieuThongKe['ngay_thong_ke'] ?? now()->toDateString();
        $nhanVien = auth('staff')->user();
        $thongKeCaNhan = $chiNhanhId
            ? $thongKeService->thongKeDichVu($nhanVien->id, $chiNhanhId, $ngayThongKe, $ngayThongKe)
            : null;
        $tuKhoa = $duLieuThongKe['q'] ?? null;
        $trangThai = $duLieuThongKe['trang_thai'] ?? 'chua_giao';

        $veCombos = VeCombo::with('comboDichVu', 've.user', 've.ghe', 've.suatChieu.phim', 've.suatChieu.phongChieu.chiNhanh')
            ->whereHas('ve', fn ($query) => $query->where('trang_thai', 'da_thanh_toan'))
            ->when($chiNhanhId, function ($query) use ($chiNhanhId) {
                $query->whereHas('ve.suatChieu.phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId));
            })
            ->when($trangThai === 'chua_giao', fn ($query) => $query->where('da_giao', false))
            ->when($trangThai === 'da_giao', fn ($query) => $query->where('da_giao', true))
            ->when(isset(VeCombo::TRANG_THAI_CHUAN_BI[$trangThai]), fn ($query) => $query->where('da_giao', false)->where('trang_thai_chuan_bi', $trangThai))
            ->when($tuKhoa, function ($query) use ($tuKhoa) {
                $query->where(function ($q) use ($tuKhoa) {
                    $q->whereHas('comboDichVu', fn ($combo) => $combo->where('ten_combo', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve', fn ($ve) => $ve->where('ma_ve', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve', fn ($ve) => $ve->where('ma_dat_ve', 'like', "%{$tuKhoa}%")->orWhere('khach_ten', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve', fn ($ve) => $ve->where('khach_email', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve', fn ($ve) => $ve->where('khach_so_dien_thoai', 'like', "%{$tuKhoa}%"))
                        ->orWhereHas('ve.user', function ($userQuery) use ($tuKhoa): void {
                            $userQuery->where('email', 'like', "%{$tuKhoa}%")
                                ->orWhere('so_dien_thoai', 'like', "%{$tuKhoa}%");
                        })
                        ->orWhereHas('ve.suatChieu.phim', fn ($phim) => $phim->where('ten_phim', 'like', "%{$tuKhoa}%"));
                });
            })
            ->join('ve', 've.id', '=', 've_combo.ve_id')
            ->join('suat_chieu', 'suat_chieu.id', '=', 've.suat_chieu_id')
            ->select('ve_combo.*')
            ->orderByRaw('CASE WHEN suat_chieu.ngay_chieu > ? OR (suat_chieu.ngay_chieu = ? AND suat_chieu.gio_bat_dau >= ?) THEN 0 ELSE 1 END',
                [now()->toDateString(), now()->toDateString(), now()->format('H:i:s')])
            ->orderBy('suat_chieu.ngay_chieu')->orderBy('suat_chieu.gio_bat_dau')->orderBy('ve_combo.id')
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
                    $query->where('ma_ve', $request->ma_ve)->orWhere('ma_dat_ve', $request->ma_ve)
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

        $veList = collect();
        if ($ve) {
            $veList = Ve::with('veCombos.comboDichVu', 'ghe')
                ->where('trang_thai', 'da_thanh_toan')->where('nguon_dat', $ve->nguon_dat)
                ->whereHas('suatChieu.phongChieu', fn ($phong) => $phong->where('chi_nhanh_id', $ve->suatChieu->phongChieu->chi_nhanh_id))
                ->where(fn ($query) => $ve->ma_dat_ve ? $query->where('ma_dat_ve', $ve->ma_dat_ve) : $query->whereKey($ve->id))
                ->orderBy('id')->get();
        }
        return view('staff.dich_vu.tra_cuu', compact('ve', 'veList'));
    }

    public function giao(VeCombo $veCombo)
    {
        try {
            DB::transaction(function () use ($veCombo) {
                $ticket = Ve::whereKey($veCombo->ve_id)->lockForUpdate()->firstOrFail();
                $this->kiemTraChiNhanh($ticket);
                $line = VeCombo::whereKey($veCombo->id)->lockForUpdate()->firstOrFail();
                if ($ticket->trang_thai !== 'da_thanh_toan') throw ValidationException::withMessages(['loi' => 'Chỉ giao combo cho vé đã thanh toán, chưa hoàn/hủy.']);
                if ($line->da_giao) throw ValidationException::withMessages(['loi' => 'Combo này đã được giao trước đó.']);
                $line->update(['da_giao' => true, 'thoi_gian_giao' => now(), 'giao_boi_id' => auth('staff')->id()]);
            }, 3);
        } catch (ValidationException $error) { return back()->withErrors($error->errors()); }
        return back()->with('thongbao', 'Đã xác nhận giao combo cho khách.');
    }

    public function giaoNhieu(Request $request, Ve $ve)
    {
        $this->kiemTraChiNhanh($ve);
        $data = $request->validate(['combo' => 'required|array|min:1', 'combo.*' => 'required|integer|distinct|min:1']);
        $ids = array_map('intval', $data['combo']);
        DB::transaction(function () use ($ve, $ids) {
            $tickets = Ve::where('nguon_dat', $ve->nguon_dat)
                ->whereHas('suatChieu.phongChieu', fn ($q) => $q->where('chi_nhanh_id', $ve->suatChieu->phongChieu->chi_nhanh_id))
                ->where(fn ($q) => $ve->ma_dat_ve ? $q->where('ma_dat_ve', $ve->ma_dat_ve) : $q->whereKey($ve->id))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lines = VeCombo::whereKey($ids)->whereIn('ve_id', $tickets->keys())->orderBy('id')->lockForUpdate()->get();
            if ($lines->count() !== count($ids) || $lines->contains(fn ($line) => $line->da_giao || $tickets[$line->ve_id]->trang_thai !== 'da_thanh_toan')) {
                throw ValidationException::withMessages(['combo' => 'Có combo đã giao, thuộc đơn khác hoặc vé không còn hợp lệ. Kiểm tra lại danh sách.']);
            }
            VeCombo::whereKey($lines->modelKeys())->update(['da_giao' => true, 'thoi_gian_giao' => now(), 'giao_boi_id' => auth('staff')->id()]);
        }, 3);

        return back()->with('thongbao', 'Đã giao các món đã chọn.');
    }

    public function chuanBi(Request $request, VeCombo $veCombo)
    {
        $data = $request->validate(['trang_thai' => ['required', \Illuminate\Validation\Rule::in(array_keys(VeCombo::TRANG_THAI_CHUAN_BI))]]);
        DB::transaction(function () use ($veCombo, $data) {
            $ve = Ve::whereKey($veCombo->ve_id)->lockForUpdate()->firstOrFail();
            $this->kiemTraChiNhanh($ve);
            $combo = VeCombo::whereKey($veCombo->id)->lockForUpdate()->firstOrFail();
            if ($combo->da_giao || $ve->trang_thai !== 'da_thanh_toan') {
                throw ValidationException::withMessages(['combo' => 'Combo đã giao hoặc vé không còn đủ điều kiện.']);
            }
            $combo->trang_thai_chuan_bi = $data['trang_thai'];
            $combo->save();
        }, 3);

        return back()->with('thongbao', 'Đã cập nhật trạng thái chuẩn bị combo.');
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
