<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChiNhanh;
use App\Models\Ve;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuanLyVeController extends Controller
{
    public function index(Request $request): View
    {
        $ves = Ve::with('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $tuKhoa = trim((string) $request->query('q'));
                $query->where(function ($query) use ($tuKhoa): void {
                    $query->where('ma_ve', 'like', "%{$tuKhoa}%")
                        ->orWhere('ma_dat_ve', 'like', "%{$tuKhoa}%")
                        ->orWhere('khach_so_dien_thoai', 'like', "%{$tuKhoa}%")
                        ->orWhere('khach_email', 'like', "%{$tuKhoa}%")
                        ->orWhere('khach_ten', 'like', "%{$tuKhoa}%");
                });
            })
            ->when($request->filled('trang_thai'), fn ($query) => $query->where('trang_thai', $request->query('trang_thai')))
            ->when($request->filled('nguon_dat'), fn ($query) => $query->where('nguon_dat', $request->query('nguon_dat')))
            ->when($request->filled('chi_nhanh_id'), function ($query) use ($request): void {
                $query->whereHas('suatChieu.phongChieu', fn ($query) => $query->where('chi_nhanh_id', $request->integer('chi_nhanh_id')));
            })
            ->when($request->filled('tu_ngay'), function ($query) use ($request): void {
                $query->whereHas('suatChieu', fn ($query) => $query->whereDate('ngay_chieu', '>=', $request->query('tu_ngay')));
            })
            ->when($request->filled('den_ngay'), function ($query) use ($request): void {
                $query->whereHas('suatChieu', fn ($query) => $query->whereDate('ngay_chieu', '<=', $request->query('den_ngay')));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.ve.index', [
            'ves' => $ves,
            'chiNhanhs' => ChiNhanh::orderBy('ten_chi_nhanh')->get(),
        ]);
    }

    public function show(Ve $ve): View
    {
        $ve->load('user', 'suatChieu.phim', 'suatChieu.phongChieu.chiNhanh', 'ghe', 'veCombos.comboDichVu');

        return view('admin.ve.show', compact('ve'));
    }

    public function huyDacCach(Request $request, Ve $ve): RedirectResponse
    {
        $data = $request->validate([
            'ly_do' => ['required', 'string', 'max:500'],
        ], [
            'ly_do.required' => 'Vui lòng nhập lý do hủy vé.',
        ]);

        if ($ve->trang_thai === 'da_huy') {
            return back()->withErrors(['loi' => 'Vé này đã được hủy trước đó.']);
        }

        $ve->update([
            'trang_thai' => 'da_huy',
            'ly_do_huy' => $data['ly_do'],
            'huy_boi' => auth('staff')->user()->ho_ten,
            'huy_luc' => now(),
        ]);

        return back()->with('thongbao', 'Đã hủy vé đặc cách.');
    }
}
