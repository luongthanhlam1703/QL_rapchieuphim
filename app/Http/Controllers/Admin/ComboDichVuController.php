<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComboDichVu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ComboDichVuController extends Controller
{
    public function index(Request $request): View
    {
        $query = ComboDichVu::latest();

        if ($request->filled('keyword')) {
            $query->where('ten_combo', 'like', '%' . $request->keyword . '%');
        }

        return view('admin.combo.index', [
            'combos' => $query->paginate(10)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.combo.create', [
            'combo' => new ComboDichVu(['con_ban' => true]),
            'action' => route('admin.combo.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);

        if ($request->hasFile('hinh_anh')) {
            $data['hinh_anh'] = Storage::disk('public')->url($request->file('hinh_anh')->store('combo', 'public'));
        }

        ComboDichVu::create($data);

        return redirect()->route('admin.combo.index')->with('thongbao', 'Đã thêm combo.');
    }

    public function edit(ComboDichVu $combo): View
    {
        return view('admin.combo.edit', [
            'combo' => $combo,
            'action' => route('admin.combo.update', $combo),
            'method' => 'PUT',
        ]);
    }

    public function update(Request $request, ComboDichVu $combo): RedirectResponse
    {
        $data = $this->validateData($request);

        if ($request->hasFile('hinh_anh')) {
            $this->xoaHinhAnhCu($combo->hinh_anh);
            $data['hinh_anh'] = Storage::disk('public')->url($request->file('hinh_anh')->store('combo', 'public'));
        }

        $combo->update($data);

        return redirect()->route('admin.combo.index')->with('thongbao', 'Đã cập nhật combo.');
    }

    public function destroy(ComboDichVu $combo): RedirectResponse
    {
        if ($combo->veCombos()->exists()) {
            return back()->withErrors([
                'loi' => 'Không thể xóa combo đã từng được bán, hãy tắt trạng thái đang bán thay vì xóa.',
            ]);
        }

        $this->xoaHinhAnhCu($combo->hinh_anh);
        $combo->delete();

        return redirect()->route('admin.combo.index')->with('thongbao', 'Đã xóa combo.');
    }

    private function validateData(Request $request): array
    {
        $request->merge([
            'con_ban' => $request->boolean('con_ban'),
        ]);

        return $request->validate([
            'ten_combo' => ['required', 'string', 'max:255'],
            'mo_ta' => ['nullable', 'string'],
            'gia' => ['required', 'numeric', 'min:0'],
            'hinh_anh' => ['nullable', 'image', 'max:4096'],
            'con_ban' => ['boolean'],
        ], [
            'ten_combo.required' => 'Nhập tên combo.',
            'gia.required' => 'Nhập giá combo.',
            'hinh_anh.image' => 'Ảnh combo phải là tệp hình ảnh.',
        ]);
    }

    private function xoaHinhAnhCu(?string $hinhAnh): void
    {
        if (! $hinhAnh || ! str_starts_with($hinhAnh, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(Str::after($hinhAnh, '/storage/'));
    }
}
