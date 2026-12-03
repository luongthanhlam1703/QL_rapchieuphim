<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Models\NhatKyDangNhap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class LoginController extends Controller
{
    private const VAI_TRO = [
        'admin' => 'Admin',
        'chu' => 'Chủ',
        'quan_ly' => 'Quản lý',
        'thu_ngan' => 'Thu ngân',
        'nhan_vien_ban_ve' => 'Nhân viên bán vé',
        'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
        'nhan_vien_soat_ve' => 'Nhân viên soát vé',
        'ky_thuat_vien' => 'Kỹ thuật viên',
    ];

    private const ROUTE_THEO_VAI_TRO = [
        'admin' => 'admin.thongke.index',
        'chu' => 'staff.chu',
        'quan_ly' => 'staff.quan_ly',
        'thu_ngan' => 'staff.thungan.index',
        'nhan_vien_ban_ve' => 'staff.banve.index',
        'nhan_vien_dich_vu' => 'staff.dich_vu',
        'nhan_vien_soat_ve' => 'staff.soat_ve',
        'ky_thuat_vien' => 'staff.ky_thuat',
    ];

    public function showLoginForm()
    {
        return response()->view('staff.auth.login', [
            'vaiTros' => self::VAI_TRO,
            'nhanVien' => Auth::guard('staff')->user(),
            'tenVaiTro' => $this->tenVaiTro(Auth::guard('staff')->user()?->vai_tro),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function dashboard()
    {
        return redirect()->route('staff.login');
    }

    public function tiepTuc()
    {
        $nhanVien = Auth::guard('staff')->user();

        if (! $nhanVien) {
            return redirect()->route('staff.login');
        }

        if (isset(self::ROUTE_THEO_VAI_TRO[$nhanVien->vai_tro])) {
            return redirect()->route(self::ROUTE_THEO_VAI_TRO[$nhanVien->vai_tro]);
        }

        return redirect()->route('staff.role.home', ['vaiTro' => $nhanVien->vai_tro]);
    }

    public function roleHome(string $vaiTro)
    {
        $nhanVien = Auth::guard('staff')->user();

        if (! $nhanVien || $nhanVien->vai_tro !== $vaiTro) {
            abort(403, 'Bạn không có quyền truy cập giao diện này.');
        }

        return view('staff.role_home', [
            'tenVaiTro' => $this->tenVaiTro($vaiTro),
            'vaiTro' => $vaiTro,
        ]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'vai_tro' => ['required', Rule::in(array_keys(self::VAI_TRO))],
        ], [
            'vai_tro.required' => 'Vui lòng chọn chức vụ để đăng nhập.',
            'vai_tro.in' => 'Chức vụ đã chọn không hợp lệ.',
        ]);

        $credentials = $request->only('email', 'password');
        $nhanVien = NhanVien::where('email', $credentials['email'])->first();
        $credentials['trang_thai'] = 'dang_lam';

        if (Auth::guard('staff')->attemptWhen(
            $credentials,
            fn (NhanVien $user) => $user->vai_tro === $validated['vai_tro'],
            false
        )) {
            $request->session()->regenerate();
            $request->session()->put('staff_last_activity', now()->timestamp);
            $nhanVien = Auth::guard('staff')->user();
            $nhanVien->forceFill([
                'dang_nhap_cuoi_luc' => now(),
                'hoat_dong_cuoi_luc' => now(),
            ])->save();
            $this->ghiNhatKy($request, $nhanVien, $credentials['email'], 'thanh_cong');

            if ($request->expectsJson()) {
                return response()->json([
                    'html' => view('staff.auth.welcome', [
                        'nhanVien' => $nhanVien,
                        'tenVaiTro' => $this->tenVaiTro($nhanVien->vai_tro),
                    ])->render(),
                ])->header('Cache-Control', 'no-store, private');
            }

            return redirect()->route('staff.login');
        }

        $lyDo = 'Sai mật khẩu';
        $thongBao = 'Email hoặc mật khẩu không đúng, hoặc tài khoản đã nghỉ.';
        if (! $nhanVien) {
            $lyDo = 'Email không tồn tại';
        } elseif ($nhanVien->trang_thai === 'da_nghi') {
            $lyDo = 'Tài khoản đã ngừng hoạt động';
        } elseif (! Hash::check($credentials['password'], $nhanVien->password)) {
            $lyDo = 'Sai mật khẩu';
        } elseif ($nhanVien->vai_tro !== $validated['vai_tro'] && $nhanVien->trang_thai === 'dang_lam') {
            $lyDo = 'Không có quyền truy cập chức vụ: '.$validated['vai_tro'];
            $thongBao = 'Bạn không có quyền truy cập vào chức vụ này.';
        }

        $this->ghiNhatKy($request, $nhanVien, $credentials['email'], 'that_bai', $lyDo);

        if ($request->expectsJson()) {
            return response()->json(['errors' => ['email' => [$thongBao]]], 422);
        }

        return back()->withErrors([
            'email' => $thongBao,
        ])->onlyInput('email', 'vai_tro');
    }

    public function confirmLogout()
    {
        if (! Auth::guard('staff')->check()) {
            return redirect()->route('staff.login');
        }

        return response()->view('staff.auth.confirm_logout')
            ->header('Cache-Control', 'no-store, private');
    }

    public function logout(Request $request)
    {
        $nhanVien = Auth::guard('staff')->user();
        if ($nhanVien) {
            $this->ghiNhatKy($request, $nhanVien, $nhanVien->email, 'dang_xuat');
            $nhanVien->forceFill([
                'hoat_dong_cuoi_luc' => null,
            ])->save();
        }

        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/staff/login');
    }

    private function tenVaiTro(?string $vaiTro): string
    {
        return self::VAI_TRO[$vaiTro] ?? ($vaiTro ?: 'Nhân viên');
    }

    private function ghiNhatKy(Request $request, ?NhanVien $nhanVien, string $email, string $ketQua, ?string $lyDo = null): void
    {
        NhatKyDangNhap::create([
            'nhan_vien_id' => $nhanVien?->id,
            'email' => $email,
            'ket_qua' => $ketQua,
            'ly_do' => $lyDo,
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }
}
