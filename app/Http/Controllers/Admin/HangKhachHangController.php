<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HangKhachHang;
use App\Models\User;
use App\Models\VeGiamGia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HangKhachHangController extends Controller
{
    public function index(): View
    {
        return view('admin.hang_khach_hang.index', [
            'hangKhachHangs' => HangKhachHang::orderBy('thu_tu')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.hang_khach_hang.create', [
            'hang' => new HangKhachHang([
                'dang_hoat_dong' => true,
                'thu_tu' => (int) HangKhachHang::max('thu_tu') + 1,
                'giam_gia_dau_thang_phan_tram' => 0,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->kiemTraKhoangChiTieu($data);
        HangKhachHang::create($data);

        return redirect()->route('admin.hang.index')->with('thongbao', 'Đã thêm hạng khách hàng.');
    }

    public function edit(HangKhachHang $hang): View
    {
        return view('admin.hang_khach_hang.edit', compact('hang'));
    }

    public function update(Request $request, HangKhachHang $hang): RedirectResponse
    {
        $data = $this->validateData($request, $hang);
        $this->kiemTraKhoangChiTieu($data, $hang);
        $hang->update($data);

        return redirect()->route('admin.hang.index')->with('thongbao', 'Đã cập nhật hạng khách hàng.');
    }

    public function destroy(HangKhachHang $hang): RedirectResponse
    {
        if (VeGiamGia::where('hang_khach_hang_id', $hang->id)->exists()) {
            return back()->withErrors([
                'loi' => 'Không thể xóa hạng đang được dùng làm đối tượng ưu đãi. Hãy tắt hạng hoặc đổi đối tượng của mã giảm giá trước.',
            ]);
        }

        if (User::where('cap_bac', $hang->ten_hang)->exists()) {
            return back()->withErrors([
                'loi' => 'Không thể xóa hạng đang được gán cho khách hàng, hãy tắt trạng thái hoạt động thay vì xóa.',
            ]);
        }

        $hang->delete();

        return redirect()->route('admin.hang.index')->with('thongbao', 'Đã xóa hạng khách hàng.');
    }

    private function validateData(Request $request, ?HangKhachHang $hang = null): array
    {
        $request->merge(['dang_hoat_dong' => $request->boolean('dang_hoat_dong')]);

        return $request->validate([
            'ma_hang' => ['required', 'string', 'max:255', Rule::unique('hang_khach_hang', 'ma_hang')->ignore($hang?->id)],
            'ten_hang' => ['required', 'string', 'max:255'],
            'muc_chi_tieu_tu' => ['required', 'integer', 'min:0'],
            'muc_chi_tieu_den' => ['nullable', 'integer', 'gt:muc_chi_tieu_tu'],
            'mo_ta' => ['nullable', 'string'],
            'thu_tu' => ['required', 'integer'],
            'dang_hoat_dong' => ['boolean'],
            'giam_gia_dau_thang_phan_tram' => ['required', 'integer', 'between:0,100'],
            'giam_gia_dau_thang_toi_da' => ['nullable', 'integer', 'min:0'],
        ], [
            'ma_hang.unique' => 'Mã hạng đã tồn tại.',
            'muc_chi_tieu_den.gt' => 'Mức chi tiêu đến phải lớn hơn mức chi tiêu từ.',
        ]);
    }

    private function kiemTraKhoangChiTieu(array $data, ?HangKhachHang $hang = null): void
    {
        if (! $data['dang_hoat_dong']) {
            return;
        }

        $tu = (int) $data['muc_chi_tieu_tu'];
        $mucChiTieuDen = $data['muc_chi_tieu_den'] ?? null;
        $den = $mucChiTieuDen === null ? PHP_INT_MAX : (int) $mucChiTieuDen;

        $biTrung = HangKhachHang::where('dang_hoat_dong', true)
            ->when($hang, fn ($query) => $query->whereKeyNot($hang->id))
            ->get()
            ->contains(function (HangKhachHang $hangKhac) use ($tu, $den): bool {
                $tuKhac = (int) $hangKhac->muc_chi_tieu_tu;
                $denKhac = $hangKhac->muc_chi_tieu_den === null ? PHP_INT_MAX : (int) $hangKhac->muc_chi_tieu_den;

                return $tu <= $denKhac && $den >= $tuKhac;
            });

        if ($biTrung) {
            throw ValidationException::withMessages([
                'muc_chi_tieu_tu' => 'Khoảng chi tiêu bị chồng lấn với một hạng khách hàng đang hoạt động.',
            ]);
        }
    }
}
