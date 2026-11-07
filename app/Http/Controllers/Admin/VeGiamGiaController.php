<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VeGiamGia;
use App\Models\HangKhachHang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VeGiamGiaController extends Controller
{
    public function index(Request $request): View
    {
        $tuKhoa = trim((string) $request->query('q', ''));
        $maGiamGias = VeGiamGia::with('hangKhachHang')
            ->when($tuKhoa !== '', function ($query) use ($tuKhoa): void {
                $query->where(function ($query) use ($tuKhoa): void {
                    $query->where('ma_giam_gia', 'like', "%{$tuKhoa}%")
                        ->orWhere('ten_chuong_trinh', 'like', "%{$tuKhoa}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.ve_giam_gia.index', compact('maGiamGias', 'tuKhoa'));
    }

    public function create(): View
    {
        return view('admin.ve_giam_gia.create', [
            'hangKhachHangs' => HangKhachHang::orderBy('thu_tu')->get(),
            'maGiamGia' => new VeGiamGia([
                'loai_giam' => 'phan_tram',
                'don_hang_toi_thieu' => 0,
                'dang_hoat_dong' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        VeGiamGia::create($this->validateData($request));

        return redirect()->route('admin.magiamgia.index')->with('thongbao', 'Đã thêm mã giảm giá.');
    }

    public function edit(VeGiamGia $maGiamGia): View
    {
        return view('admin.ve_giam_gia.edit', [
            'maGiamGia' => $maGiamGia,
            'hangKhachHangs' => HangKhachHang::orderBy('thu_tu')->get(),
        ]);
    }

    public function update(Request $request, VeGiamGia $maGiamGia): RedirectResponse
    {
        $maGiamGia->update($this->validateData($request, $maGiamGia));

        return redirect()->route('admin.magiamgia.index')->with('thongbao', 'Đã cập nhật mã giảm giá.');
    }

    public function destroy(VeGiamGia $maGiamGia): RedirectResponse
    {
        if ($maGiamGia->so_luong_da_dung > 0) {
            return back()->withErrors([
                'loi' => 'Không thể xóa mã đã từng được sử dụng, hãy tắt trạng thái hoạt động thay vì xóa.',
            ]);
        }

        $maGiamGia->delete();

        return redirect()->route('admin.magiamgia.index')->with('thongbao', 'Đã xóa mã giảm giá.');
    }

    private function validateData(Request $request, ?VeGiamGia $maGiamGia = null): array
    {
        $request->merge([
            'ma_giam_gia' => strtoupper(trim((string) $request->input('ma_giam_gia'))),
            'dang_hoat_dong' => $request->boolean('dang_hoat_dong'),
            'giam_toi_da' => $request->input('loai_giam') === 'phan_tram' ? $request->input('giam_toi_da') : null,
            'hang_khach_hang_id' => $request->input('doi_tuong') === 'hang_thanh_vien' ? $request->input('hang_khach_hang_id') : null,
        ]);

        return $request->validate([
            'ma_giam_gia' => ['required', 'string', 'max:60', Rule::unique('ve_giam_gia', 'ma_giam_gia')->ignore($maGiamGia?->id)],
            'ten_chuong_trinh' => ['required', 'string', 'max:255'],
            'mo_ta' => ['nullable', 'string'],
            'loai_giam' => ['required', Rule::in(['phan_tram', 'so_tien'])],
            'gia_tri_giam' => ['required', 'integer', 'min:1', Rule::when($request->input('loai_giam') === 'phan_tram', ['max:100'])],
            'giam_toi_da' => ['nullable', 'integer', 'min:0'],
            'don_hang_toi_thieu' => ['required', 'integer', 'min:0'],
            'so_luong' => ['nullable', 'integer', 'min:1'],
            'bat_dau_luc' => ['nullable', 'date'],
            'ket_thuc_luc' => ['nullable', 'date', 'after:bat_dau_luc'],
            'dang_hoat_dong' => ['boolean'],
            'doi_tuong' => ['required', Rule::in(array_keys(VeGiamGia::DOI_TUONG))],
            'hang_khach_hang_id' => ['required_if:doi_tuong,hang_thanh_vien', 'nullable', 'integer', Rule::exists('hang_khach_hang', 'id')],
        ], [
            'ma_giam_gia.unique' => 'Mã giảm giá đã tồn tại.',
            'hang_khach_hang_id.exists' => 'Đối tượng khách hàng không hợp lệ.',
            'doi_tuong.required' => 'Vui lòng chọn đối tượng áp dụng.',
            'doi_tuong.in' => 'Đối tượng áp dụng không hợp lệ.',
            'hang_khach_hang_id.required_if' => 'Vui lòng chọn hạng khách hàng được áp dụng.',
            'hang_khach_hang_id.integer' => 'Vui lòng chọn đối tượng khách hàng hợp lệ.',
            'gia_tri_giam.max' => 'Giá trị giảm theo phần trăm không được vượt quá 100%.',
            'ket_thuc_luc.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
        ]);
    }
}
