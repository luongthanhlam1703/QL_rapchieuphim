<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TagController extends Controller
{
    private const LOAI_TAGS = [
        'the_loai' => 'Thể loại',
        'ngon_ngu' => 'Quốc gia',
    ];

    private const TAG_MAC_DINH = [
        'the_loai' => ['Hanh dong', 'Kinh di', 'Gia dinh', 'Hai', 'Tinh cam', 'Tam ly'],
        'ngon_ngu' => ['Viet Nam', 'Han Quoc', 'Trung Quoc'],
    ];

    public function index(Request $request): View
    {
        $this->taoTagMacDinh();

        $loaiDangChon = $request->query('loai', 'the_loai');
        if (! array_key_exists($loaiDangChon, self::LOAI_TAGS)) {
            $loaiDangChon = 'the_loai';
        }

        $tags = Tag::where('loai', $loaiDangChon)
            ->latest()
            ->get();

        return view('admin.tag.index', [
            'tags' => $tags,
            'loaiTags' => self::LOAI_TAGS,
            'loaiDangChon' => $loaiDangChon,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ten_tag' => ['required', 'string', 'max:255'],
            'loai' => ['required', 'in:the_loai,ngon_ngu'],
        ], [
            'ten_tag.required' => 'Nhập tên tag trước khi thêm.',
        ]);

        $slug = Str::slug($data['ten_tag']);

        if (Tag::where('slug', $slug)->exists()) {
            return back()
                ->withErrors(['ten_tag' => 'Ten tag da ton tai.'])
                ->withInput();
        }

        Tag::create([
            'ten_tag' => $data['ten_tag'],
            'slug' => $slug,
            'loai' => $data['loai'],
        ]);

        return redirect()
            ->route('admin.tag.index', ['loai' => $data['loai']])
            ->with('thongbao', 'Đã thêm tag.');
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate([
            'ten_tag' => ['required', 'string', 'max:255'],
            'loai' => ['required', 'in:the_loai,ngon_ngu'],
        ]);

        $slug = Str::slug($data['ten_tag']);

        if (Tag::where('slug', $slug)->whereKeyNot($tag->id)->exists()) {
            return back()
                ->withErrors(['ten_tag' => 'Ten tag da ton tai, khong the doi trung voi tag khac.'])
                ->withInput();
        }

        $tag->update([
            'ten_tag' => $data['ten_tag'],
            'slug' => $slug,
            'loai' => $data['loai'],
        ]);

        return redirect()
            ->route('admin.tag.index', ['loai' => $data['loai']])
            ->with('thongbao', 'Đã cập nhật tag.');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $loai = $tag->loai;
        $phimsDangDung = $tag->phims()
            ->orderBy('ten_phim')
            ->get(['phim.id', 'ten_phim']);
        $soPhimDangDung = $phimsDangDung->count();

        if ($soPhimDangDung > 0) {
            return redirect()
                ->route('admin.tag.index', ['loai' => $loai])
                ->with('tag_delete_blocked', [
                    'ten_tag' => $tag->ten_tag,
                    'so_phim' => $soPhimDangDung,
                    'phims' => $phimsDangDung->map(fn ($phim) => [
                        'ten_phim' => $phim->ten_phim,
                        'url' => route('admin.phim.edit', $phim),
                    ])->values()->all(),
                ]);
        }

        $tag->delete();

        return redirect()
            ->route('admin.tag.index', ['loai' => $loai])
            ->with('thongbao', 'Đã xóa tag.');
    }

    private function taoTagMacDinh(): void
    {
        foreach (self::TAG_MAC_DINH as $loai => $tenTags) {
            foreach ($tenTags as $tenTag) {
                Tag::firstOrCreate(
                    ['slug' => Str::slug($tenTag)],
                    ['ten_tag' => $tenTag, 'loai' => $loai]
                );
            }
        }
    }
}
