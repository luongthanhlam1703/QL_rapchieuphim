<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Phim;
use App\Models\Tag;
use App\Services\SuatChieuKhaDungService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PhimController extends Controller
{
    private const TRANG_THAI = [
        'dang_chieu' => 'Đang chiếu',
        'sap_chieu' => 'Sắp chiếu',
        'ngung_chieu' => 'Ngừng chiếu',
    ];

    private const TAG_MAC_DINH = [
        'the_loai' => ['Hanh dong', 'Kinh di', 'Gia dinh', 'Hai', 'Tinh cam', 'Tam ly'],
        'ngon_ngu' => ['Viet Nam', 'Han Quoc', 'Trung Quoc'],
    ];

    public function index(Request $request): View
    {
        $query = Phim::with('tags')->latest();

        if ($request->filled('keyword')) {
            $query->where('ten_phim', 'like', '%' . $request->keyword . '%');
        }

        if ($request->filled('trang_thai')) {
            $query->where('trang_thai', $request->trang_thai);
        }

        return view('admin.phim.index', [
            'phims' => $query->paginate(10)->withQueryString(),
            'trangThais' => self::TRANG_THAI,
        ]);
    }

    public function create(): View
    {
        $this->taoTagMacDinh();

        return view('admin.phim.form', $this->duLieuForm([
            'phim' => new Phim(['trang_thai' => 'sap_chieu']),
            'action' => route('admin.phim.store'),
            'method' => 'POST',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $data = $this->ganDuLieuPhu($data, $request);

        if ($request->hasFile('poster')) {
            $data['poster'] = Storage::disk('public')->url($request->file('poster')->store('posters', 'public'));
        }

        $phim = Phim::create($data);
        $phim->tags()->sync($request->input('tags', []));

        return redirect()->route('admin.phim.index')->with('thongbao', 'Đã thêm phim.');
    }

    public function edit(Phim $phim): View
    {
        $this->taoTagMacDinh();
        $phim->load('tags');

        return view('admin.phim.form', $this->duLieuForm([
            'phim' => $phim,
            'action' => route('admin.phim.update', $phim),
            'method' => 'PUT',
        ]));
    }

    public function update(Request $request, Phim $phim): RedirectResponse
    {
        $data = $this->validateData($request);
        $data = $this->ganDuLieuPhu($data, $request);

        if ($request->hasFile('poster')) {
            $this->xoaPosterCu($phim->poster);
            $data['poster'] = Storage::disk('public')->url($request->file('poster')->store('posters', 'public'));
        }

        $phim->update($data);
        $phim->tags()->sync($request->input('tags', []));

        return redirect()->route('admin.phim.index')->with('thongbao', 'Đã cập nhật phim.');
    }

    public function destroy(Phim $phim, SuatChieuKhaDungService $khaDungService): RedirectResponse
    {
        $suatDauTien = $phim->suatChieus()->orderBy('ngay_chieu')->orderBy('gio_bat_dau')->first();
        if ($suatDauTien && $khaDungService->daBatDau($suatDauTien)) {
            return back()->withErrors(['loi' => 'Không thể xóa phim có suất chiếu đã bắt đầu.']);
        }

        $this->xoaPosterCu($phim->poster);
        $phim->delete();

        return redirect()->route('admin.phim.index')->with('thongbao', 'Đã xóa phim.');
    }

    private function duLieuForm(array $data): array
    {
        return array_merge($data, [
            'trangThais' => self::TRANG_THAI,
            'tagsTheLoai' => Tag::where('loai', 'the_loai')->orderBy('ten_tag')->get(),
            'tagsQuocGia' => Tag::where('loai', 'ngon_ngu')->orderBy('ten_tag')->get(),
        ]);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'ten_phim' => ['required', 'string', 'max:255'],
            'thoi_luong' => ['required', 'integer', 'min:1'],
            'trang_thai' => ['required', 'in:dang_chieu,sap_chieu,ngung_chieu'],
            'an_khoi_danh_muc' => ['sometimes', 'boolean'],
            'mo_ta' => ['nullable', 'string'],
            'dao_dien' => ['nullable', 'string', 'max:255'],
            'dien_vien' => ['nullable', 'string', 'max:255'],
            'quoc_gia' => ['nullable', 'string', 'max:255'],
            'ngay_khoi_chieu' => ['nullable', 'date'],
            'poster' => ['nullable', 'image', 'max:4096'],
            'trailer_url' => ['nullable', 'url', 'max:255'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
        ]);
    }

    private function ganDuLieuPhu(array $data, Request $request): array
    {
        $tags = Tag::whereIn('id', $request->input('tags', []))->get();
        $theLoai = $tags->where('loai', 'the_loai')->pluck('ten_tag')->join(', ');
        $quocGia = $tags->where('loai', 'ngon_ngu')->pluck('ten_tag')->join(', ');

        $data['the_loai'] = $theLoai ?: 'Chưa phân loại';
        $data['quoc_gia'] = $data['quoc_gia'] ?: ($quocGia ?: null);

        unset($data['tags']);

        return $data;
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

    private function xoaPosterCu(?string $poster): void
    {
        if (! $poster || ! str_starts_with($poster, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(Str::after($poster, '/storage/'));
    }
}
