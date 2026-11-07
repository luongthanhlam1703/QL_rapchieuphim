<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChiNhanh;
use App\Models\NhanVien;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaiKhoanController extends Controller
{
    private const VAI_TRO = [
        'chu' => 'Chủ',
        'quan_ly' => 'Quản lý',
        'thu_ngan' => 'Thu ngân',
        'nhan_vien_ban_ve' => 'Nhân viên bán vé',
        'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
        'nhan_vien_soat_ve' => 'Nhân viên soát vé',
        'ky_thuat_vien' => 'Kỹ thuật viên',
    ];

    public function index(Request $request): View
    {
        $request->validate(['chi_nhanh_id' => ['nullable', 'integer', 'exists:chi_nhanh,id']]);
        $tuKhoa = trim((string) $request->query('q', ''));
        $loai = $request->query('loai');
        $vaiTro = $request->query('vai_tro');
        $chiNhanhId = $request->query('chi_nhanh_id');
        $taiKhoans = collect();

        if ($loai !== 'khach_hang' && $vaiTro !== 'khach_hang') {
            $nhanViens = NhanVien::with('chiNhanh')
                ->whereIn('vai_tro', array_keys(self::VAI_TRO))
                ->when($tuKhoa !== '', function ($query) use ($tuKhoa): void {
                    $query->where(function ($query) use ($tuKhoa): void {
                        $query->where('ho_ten', 'like', "%{$tuKhoa}%")
                            ->orWhere('email', 'like', "%{$tuKhoa}%")
                            ->orWhere('so_dien_thoai', 'like', "%{$tuKhoa}%");
                    });
                })
                ->when($vaiTro && isset(self::VAI_TRO[$vaiTro]), fn ($query) => $query->where('vai_tro', $vaiTro))
                ->when($chiNhanhId, fn ($query) => $query->where('chi_nhanh_id', $chiNhanhId))
                ->get()
                ->map(fn (NhanVien $nhanVien) => [
                    'id' => $nhanVien->id,
                    'loai' => 'nhan_vien',
                    'ten' => $nhanVien->ho_ten,
                    'email' => $nhanVien->email,
                    'so_dien_thoai' => $nhanVien->so_dien_thoai,
                    'vai_tro' => self::VAI_TRO[$nhanVien->vai_tro],
                    'chi_nhanh' => $nhanVien->chiNhanh?->ten_chi_nhanh,
                    'trang_thai' => $nhanVien->trang_thai,
                    'created_at' => $nhanVien->created_at,
                ]);
            $taiKhoans = $taiKhoans->concat($nhanViens);
        }

        if (! $chiNhanhId && $loai !== 'nhan_vien' && (! $vaiTro || $vaiTro === 'khach_hang')) {
            $khachHangs = User::query()
                ->when($tuKhoa !== '', function ($query) use ($tuKhoa): void {
                    $query->where(function ($query) use ($tuKhoa): void {
                        $query->where('name', 'like', "%{$tuKhoa}%")
                            ->orWhere('username', 'like', "%{$tuKhoa}%")
                            ->orWhere('email', 'like', "%{$tuKhoa}%")
                            ->orWhere('so_dien_thoai', 'like', "%{$tuKhoa}%");
                    });
                })
                ->get()
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'loai' => 'khach_hang',
                    'ten' => $user->name,
                    'email' => $user->email,
                    'so_dien_thoai' => $user->so_dien_thoai,
                    'vai_tro' => 'Khách hàng',
                    'chi_nhanh' => null,
                    'trang_thai' => 'hoat_dong',
                    'created_at' => $user->created_at,
                ]);
            $taiKhoans = $taiKhoans->concat($khachHangs);
        }

        $taiKhoans = $taiKhoans->sortByDesc('created_at')->values();
        $trangHienTai = LengthAwarePaginator::resolveCurrentPage();
        $moiTrang = 20;
        $phanTrang = new LengthAwarePaginator(
            $taiKhoans->forPage($trangHienTai, $moiTrang)->values(),
            $taiKhoans->count(),
            $moiTrang,
            $trangHienTai,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.tai_khoan.index', [
            'taiKhoans' => $phanTrang,
            'vaiTros' => self::VAI_TRO,
            'chiNhanhs' => ChiNhanh::orderBy('ten_chi_nhanh')->get(['id', 'ten_chi_nhanh']),
        ]);
    }

    public function create(): View
    {
        return view('admin.tai_khoan.form', $this->duLieuForm([
            'taiKhoan' => null,
            'loaiTaiKhoan' => old('loai_tai_khoan', 'nhan_vien'),
            'action' => route('admin.taikhoan.store'),
            'method' => 'POST',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $loai = $request->validate([
            'loai_tai_khoan' => ['required', Rule::in(['nhan_vien', 'khach_hang'])],
        ])['loai_tai_khoan'];

        if ($loai === 'khach_hang') {
            $data = $this->validateKhachHang($request);
            $data['password'] = Hash::make($data['password']);
            User::create($data);
        } else {
            $data = $this->validateNhanVien($request);
            $data['password'] = Hash::make($data['password'] ?? '123456');
            NhanVien::create($data);
        }

        return redirect()->route('admin.taikhoan.index')->with('thongbao', 'Đã thêm tài khoản.');
    }

    public function edit(string $loai, int $id): View
    {
        $taiKhoan = $this->timTaiKhoan($loai, $id);

        return view('admin.tai_khoan.form', $this->duLieuForm([
            'taiKhoan' => $taiKhoan,
            'loaiTaiKhoan' => $loai,
            'action' => route('admin.taikhoan.update', [$loai, $id]),
            'method' => 'PUT',
        ]));
    }

    public function update(Request $request, string $loai, int $id): RedirectResponse
    {
        $taiKhoan = $this->timTaiKhoan($loai, $id);
        $data = $loai === 'khach_hang'
            ? $this->validateKhachHang($request, $taiKhoan)
            : $this->validateNhanVien($request, $taiKhoan);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $taiKhoan->update($data);

        return redirect()->route('admin.taikhoan.index')->with('thongbao', 'Đã cập nhật tài khoản.');
    }

    public function destroy(string $loai, int $id): RedirectResponse
    {
        $taiKhoan = $this->timTaiKhoan($loai, $id);

        if ($taiKhoan instanceof User && $taiKhoan->ves()->exists()) {
            return back()->withErrors(['loi' => 'Không thể xóa khách hàng đã có lịch sử đặt vé.']);
        }

        if ($taiKhoan instanceof NhanVien && ($taiKhoan->phanCas()->exists() || $taiKhoan->baoTrisDaBao()->exists())) {
            return back()->withErrors(['loi' => 'Không thể xóa nhân viên đã có ca làm hoặc lịch sử bảo trì. Hãy chuyển trạng thái sang đã nghỉ.']);
        }

        $taiKhoan->delete();

        return redirect()->route('admin.taikhoan.index')->with('thongbao', 'Đã xóa tài khoản.');
    }

    private function validateNhanVien(Request $request, ?NhanVien $nhanVien = null): array
    {
        return $request->validate([
            'ho_ten' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('nhan_vien', 'email')->ignore($nhanVien?->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'so_dien_thoai' => ['nullable', 'string', 'max:15'],
            'vai_tro' => ['required', Rule::in(array_keys(self::VAI_TRO))],
            'chi_nhanh_id' => [
                Rule::requiredIf($request->input('vai_tro') !== 'chu'),
                'nullable',
                'integer',
                'exists:chi_nhanh,id',
            ],
            'trang_thai' => ['required', Rule::in(['dang_lam', 'da_nghi'])],
        ], [
            'chi_nhanh_id.required' => 'Vai trò này phải được gán vào một chi nhánh.',
        ]);
    }

    private function validateKhachHang(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user?->id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'so_dien_thoai' => ['nullable', 'string', 'max:20', Rule::unique('users', 'so_dien_thoai')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
        ]);
    }

    private function timTaiKhoan(string $loai, int $id): NhanVien|User
    {
        if ($loai === 'khach_hang') {
            return User::findOrFail($id);
        }

        if ($loai !== 'nhan_vien') {
            abort(404);
        }

        return NhanVien::whereIn('vai_tro', array_keys(self::VAI_TRO))->findOrFail($id);
    }

    private function duLieuForm(array $data): array
    {
        return array_merge($data, [
            'vaiTros' => self::VAI_TRO,
            'chiNhanhs' => ChiNhanh::orderBy('ten_chi_nhanh')->get(),
        ]);
    }
}
