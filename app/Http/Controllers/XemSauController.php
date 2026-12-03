<?php

namespace App\Http\Controllers;

use App\Models\Phim;

class XemSauController extends Controller
{
    public function index()
    {
        $phims = auth()->user()
            ->phimsXemSau()
            ->trongDanhMuc()
            ->with('tags')
            ->latest('phim_xem_sau.created_at')
            ->paginate(12);

        return view('phim.xem_sau', compact('phims'));
    }

    public function toggle(Phim $phim)
    {
        abort_if($phim->an_khoi_danh_muc, 404);

        $user = auth()->user();

        if ($user->phimsXemSau()->where('phim_id', $phim->id)->exists()) {
            $user->phimsXemSau()->detach($phim->id);
            $message = 'Đã bỏ phim khỏi danh sách xem sau.';
        } else {
            $user->phimsXemSau()->attach($phim->id);
            $message = 'Đã lưu phim vào danh sách xem sau.';
        }

        return back()->with('thongbao', $message);
    }
}
