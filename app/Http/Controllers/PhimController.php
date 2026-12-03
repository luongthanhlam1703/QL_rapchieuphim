<?php

namespace App\Http\Controllers;

use App\Models\Phim;
use App\Models\Tag;
use App\Services\DanhGiaPhimService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PhimController extends Controller
{
    public function danhSach(Request $request)
    {
        $query = Phim::trongDanhMuc()->with('tags');

        if ($request->filled('keyword')) {
            $query->where('ten_phim', 'like', '%' . $request->keyword . '%');
        }

        if ($request->filled('trang_thai')) {
            $query->where('trang_thai', $request->trang_thai);
        }

        if ($request->filled('thang')) {
            $thang = Carbon::createFromFormat('Y-m', $request->thang);
            $query->whereYear('ngay_khoi_chieu', $thang->year)
                ->whereMonth('ngay_khoi_chieu', $thang->month);
        }

        if ($request->boolean('chieu_som')) {
            $query->where('trang_thai', 'sap_chieu')
                ->whereBetween('ngay_khoi_chieu', [now()->toDateString(), now()->addDays(21)->toDateString()]);
        }

        if ($request->filled('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('slug', $request->tag));
        }

        if ($request->get('sap_xep') === 'moi_nhat') {
            $query->orderByDesc('created_at');
        } elseif ($request->get('sap_xep') === 'pho_bien') {
            $query->orderBy('created_at');
        } else {
            $query->latest();
        }

        $phims = $query->paginate(12)->withQueryString();
        $tagsTheLoai = Tag::where('loai', 'the_loai')->orderBy('ten_tag')->get();
        $tagsNgonNgu = Tag::where('loai', 'ngon_ngu')->orderBy('ten_tag')->get();
        $phimDaLuuIds = auth()->check()
            ? auth()->user()->phimsXemSau()->pluck('phim_id')->all()
            : [];

        return view('phim.danh_sach', compact('phims', 'tagsTheLoai', 'tagsNgonNgu', 'phimDaLuuIds'));
    }

    public function chiTiet(Request $request, Phim $phim, DanhGiaPhimService $danhGiaPhimService)
    {
        abort_if($phim->an_khoi_danh_muc, 404);

        $request->validate(['ngay' => 'nullable|date_format:Y-m-d']);
        $phim->loadMissing('tags');
        $tatCaSuatChieu = $phim->suatChieus()
            ->with(['phongChieu' => fn ($query) => $query->withCount('ghes'), 'phongChieu.chiNhanh'])
            ->withCount(['ves as so_ghe_da_giu' => function ($query) {
                $query->where(function ($query) {
                    $query->where('trang_thai', 'da_thanh_toan')->orWhere(function ($query) {
                        $query->where('trang_thai', 'cho_thanh_toan')->where(function ($query) {
                            $query->where('nguon_dat', 'truc_tiep')->orWhere('giu_den', '>', now());
                        });
                    });
                });
            }])
            ->where('ngay_chieu', '>=', now()->toDateString())
            ->orderBy('ngay_chieu')
            ->orderBy('gio_bat_dau')
            ->get();
        $suatChieus = $tatCaSuatChieu->groupBy(fn ($suat) => $suat->phongChieu->chiNhanh->ten_chi_nhanh);
        $suatChieusTheoNgay = $tatCaSuatChieu->groupBy(fn ($suat) => Carbon::parse($suat->ngay_chieu)->format('Y-m-d'));
        $ngayChieus = collect(range(0, 6))->map(fn ($offset) => today()->addDays($offset)->toDateString())
            ->merge($suatChieusTheoNgay->keys())->unique()->sort()->values();
        $ngayDangChon = $ngayChieus->contains($request->query('ngay'))
            ? $request->query('ngay')
            : ($suatChieusTheoNgay->keys()->first() ?? today()->toDateString());

        $danhGias = $phim->danhGias()
            ->with('user')
            ->where('an_hien', true)
            ->latest()
            ->get();

        $diemTrungBinh = round((float) $danhGias->avg('so_sao'), 1);
        $danhGiaCuaToi = null;
        $duocDanhGia = false;

        if (auth()->check()) {
            $danhGiaCuaToi = $phim->danhGias()->where('user_id', auth()->id())->first();
            $duocDanhGia = $danhGiaPhimService->duocDanhGia(auth()->user(), $phim);
        }

        return view('phim.chi_tiet', compact('phim', 'suatChieus', 'suatChieusTheoNgay', 'ngayChieus', 'ngayDangChon', 'danhGias', 'diemTrungBinh', 'danhGiaCuaToi', 'duocDanhGia'));
    }
}
