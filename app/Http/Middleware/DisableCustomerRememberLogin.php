<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class DisableCustomerRememberLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $cookieName = Auth::guard('web')->getRecallerName();

        // Remove legacy remember cookies before the guard can restore a user.
        if ($request->cookies->has($cookieName)) {
            $request->cookies->remove($cookieName);
            Cookie::queue(Cookie::forget($cookieName, config('session.path'), config('session.domain')));
        }

        return $next($request);
    }
}
