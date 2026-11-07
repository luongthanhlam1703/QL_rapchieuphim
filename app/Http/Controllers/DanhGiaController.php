<?php

namespace App\Http\Controllers;

use App\Models\DanhGia;
use App\Models\Phim;
use App\Services\DanhGiaPhimService;
use Illuminate\Http\Request;

class DanhGiaController extends Controller
{
    public function luu(Request $request, Phim $phim, DanhGiaPhimService $danhGiaPhimService)
    {
        if (! $danhGiaPhimService->duocDanhGia($request->user(), $phim)) {
            return back()->withErrors('Bạn chỉ được đánh giá phim sau khi đăng nhập, đã mua vé thanh toán thành công và suất chiếu đã kết thúc.');
        }

        $duLieu = $request->validate([
            'so_sao' => 'required|integer|min:1|max:5',
            'binh_luan' => 'nullable|string|max:2000',
        ]);

        $danhGia = DanhGia::firstOrNew([
            'user_id' => $request->user()->id,
            'phim_id' => $phim->id,
        ]);

        if (! $danhGia->exists) {
            $danhGia->an_hien = true;
        }

        $danhGia->fill($duLieu)->save();

        return back()->with('thongbao', 'Lưu đánh giá thành công.');
    }

    public function xoa(DanhGia $danhGia)
    {
        if ($danhGia->user_id !== auth()->id()) {
            abort(403);
        }

        $danhGia->delete();

        return back()->with('thongbao', 'Xóa đánh giá thành công.');
    }
}
