<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckStaffRole
{
    public function handle(Request $request, Closure $next, string ...$vaiTros): Response
    {
        $nhanVien = auth('staff')->user();

        if (! $nhanVien) {
            abort(403, 'Ban chua dang nhap tai khoan noi bo.');
        }

        if ($nhanVien->vai_tro === 'admin' || in_array($nhanVien->vai_tro, $vaiTros, true)) {
            return $next($request);
        }

        abort(403, 'Ban khong co quyen truy cap chuc nang nay.');
    }
}
