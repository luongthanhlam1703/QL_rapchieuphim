<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DanhGia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DanhGiaController extends Controller
{
    public function index(Request $request): View
    {
        $query = DanhGia::query()
            ->with(['phim:id,ten_phim', 'user:id,name,email,so_dien_thoai'])
            ->latest();

        $tuKhoa = trim((string) $request->query('q', ''));
        if ($tuKhoa !== '') {
            $query->where(function ($subQuery) use ($tuKhoa) {
                $subQuery
                    ->whereHas('phim', fn ($phimQuery) => $phimQuery->where('ten_phim', 'like', '%' . $tuKhoa . '%'))
                    ->orWhereHas('user', function ($userQuery) use ($tuKhoa) {
                        $userQuery->where('name', 'like', '%' . $tuKhoa . '%');
                    });
            });
        }

        if ($request->filled('so_sao')) {
            $query->where('so_sao', (int) $request->query('so_sao'));
        }

        if ($request->query('trang_thai') === 'dang_hien') {
            $query->where('an_hien', true);
        } elseif ($request->query('trang_thai') === 'da_an') {
            $query->where('an_hien', false);
        }

        return view('admin.danh_gia.index', [
            'danhGias' => $query->paginate(12)->withQueryString(),
        ]);
    }

    public function toggle(DanhGia $danhGia): RedirectResponse
    {
        $danhGia->forceFill([
            'an_hien' => ! $danhGia->an_hien,
        ])->save();

        return back()->with('thongbao', $danhGia->an_hien ? 'Đã hiện đánh giá.' : 'Đã ẩn đánh giá.');
    }

    public function destroy(DanhGia $danhGia): RedirectResponse
    {
        $danhGia->delete();

        return back()->with('thongbao', 'Đã xóa vĩnh viễn đánh giá.');
    }
}
