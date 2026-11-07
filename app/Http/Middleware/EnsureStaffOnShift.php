<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffOnShift
{
    public function handle(Request $request, Closure $next): Response
    {
        $nhanVien = auth('staff')->user();
        $thaoTac = ! $request->isMethodSafe() || $request->routeIs('staff.thungan.inve');

        if ($thaoTac && $nhanVien?->canPhanCa() && ! $nhanVien->dangTrongCa()) {
            $message = 'Chưa vào ca làm việc. Hãy bấm Bắt đầu ca trong mục Ca của tôi khi đến giờ; ca đã kết thúc không thể thao tác lại.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message, 'errors' => ['ca_lam' => [$message]]], 403);
            }

            return redirect()->route('staff.ca_cua_toi')->withErrors(['ca_lam' => $message]);
        }

        return $next($request);
    }
}
