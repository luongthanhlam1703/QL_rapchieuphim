<?php

namespace App\Http\Middleware;

use App\Models\NhatKyDangNhap;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $nhanVien = Auth::guard('staff')->user();

        if ($nhanVien && $nhanVien->trang_thai !== 'dang_lam') {
            NhatKyDangNhap::create([
                'nhan_vien_id' => $nhanVien->id,
                'email' => $nhanVien->email,
                'ket_qua' => 'dang_xuat',
                'ly_do' => 'Tài khoản bị ngừng hoạt động',
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'created_at' => now(),
            ]);

            $nhanVien->forceFill([
                'hoat_dong_cuoi_luc' => null,
            ])->save();

            Auth::guard('staff')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('staff.login')
                ->withErrors(['email' => 'Tài khoản đã ngừng hoạt động.']);
        }

        if ($nhanVien && (! $nhanVien->hoat_dong_cuoi_luc || $nhanVien->hoat_dong_cuoi_luc->lt(now()->subSeconds(60)))) {
            DB::table('nhan_vien')
                ->where('id', $nhanVien->id)
                ->update(['hoat_dong_cuoi_luc' => now()]);
        }

        return $next($request);
    }
}
