<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffIdleSession
{
    public const MESSAGE = 'Phiên đăng nhập hết hạn, vui lòng đăng nhập lại.';
    public const IDLE_SECONDS = 7200;

    public static function expiredResponse(Request $request)
    {
        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('staff_session_expired', self::MESSAGE);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => self::MESSAGE,
                'redirect' => route('staff.login'),
            ], 401);
        }

        return redirect()->route('staff.login');
    }

    public function handle(Request $request, Closure $next)
    {
        if (! $request->is('admin', 'admin/*', 'staff', 'staff/*')) {
            return $next($request);
        }

        $staff = Auth::guard('staff');
        $last = $request->session()->get('staff_last_activity');
        if ($staff->check() && $last !== null && now()->timestamp - (int) $last >= self::IDLE_SECONDS) {
            return self::expiredResponse($request);
        }

        // The cashier's automatic refresh is explicitly marked as background.
        if ($staff->check() && ! $request->headers->has('X-Staff-Background')) {
            $request->session()->put('staff_last_activity', now()->timestamp);
        }

        return $next($request);
    }
}
