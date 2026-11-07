<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class SeparateStaffSession
{
    public function handle(Request $request, Closure $next)
    {
        $internal = $request->is('admin', 'admin/*', 'staff', 'staff/*');
        config([
            'session.lifetime' => $internal ? 120 : config('session.customer_lifetime'),
            'session.expire_on_close' => $internal ? false : config('session.customer_expire_on_close'),
        ]);
        // Choose the cookie before StartSession loads any authentication data.
        app('session')->driver()->setName(config('session.cookie') . ($internal ? '-staff' : ''));

        if ($internal) {
            // Remember-me must never bypass the two-hour idle limit.
            $recaller = Auth::guard('staff')->getRecallerName();
            $request->cookies->remove($recaller);
            Cookie::queue(Cookie::forget($recaller, config('session.path'), config('session.domain')));
        }

        return $next($request);
    }
}
