<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CheckStaffRole;
use App\Http\Middleware\EnsureStaffIsActive;
use App\Http\Middleware\DisableCustomerRememberLogin;
use App\Http\Middleware\SeparateStaffSession;
use App\Http\Middleware\StaffIdleSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [SeparateStaffSession::class, DisableCustomerRememberLogin::class], append: [StaffIdleSession::class]);
        $middleware->prependToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, StaffIdleSession::class);
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $request) =>
            $request->is('admin', 'admin/*', 'staff', 'staff/*') ? route('staff.login') : route('login'));

        $middleware->alias([
            'staff.shift' => \App\Http\Middleware\EnsureStaffOnShift::class,
            'manager.branch' => \App\Http\Middleware\EnsureManagerBranch::class,
            'staff.role' => CheckStaffRole::class,
            'staff.active' => EnsureStaffIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['account_number', 'otp']);

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $exception, \Illuminate\Http\Request $request) {
            if ($request->is('admin', 'admin/*', 'staff', 'staff/*')) {
                return StaffIdleSession::expiredResponse($request);
            }
        });
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $exception, \Illuminate\Http\Request $request) {
            if ($exception->getStatusCode() === 419 && $request->isMethod('post')
                && $request->is('staff/logout') && ! $request->expectsJson()) {
                return redirect()->route('staff.logout.confirm');
            }
            if ($exception->getStatusCode() === 419 && $request->isMethod('post')
                && $request->is('staff/login') && ! $request->expectsJson()) {
                return redirect()->route('staff.login')
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Phiên đăng nhập đã hết hạn. Vui lòng nhập lại mật khẩu để đăng nhập.']);
            }
            if ($exception->getStatusCode() === 419 && $request->is('admin', 'admin/*', 'staff', 'staff/*')
                && ! $request->is('staff/login', 'staff/logout')) {
                return StaffIdleSession::expiredResponse($request);
            }
        });
    })->create();
