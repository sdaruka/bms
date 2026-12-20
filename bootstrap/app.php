<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        channels: __DIR__.'/../routes/channels.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'payment/webhook',
        ]);
        $middleware->alias([
            'check.auth' => \App\Http\Middleware\RedirectIfNotAuthenticated::class,
            'super.admin' => \App\Http\Middleware\CheckSuperAdmin::class,
            'subscription' => \App\Http\Middleware\CheckSubscription::class,
            'company.active' => \App\Http\Middleware\CompanyActive::class,
            'company.member' => \App\Http\Middleware\CompanyMember::class,
            'role.admin' => \App\Http\Middleware\RoleAdmin::class,
            'role.staff' => \App\Http\Middleware\RoleStaff::class,
            // 'set.company' => \App\Http\Middleware\SetCompanyContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();