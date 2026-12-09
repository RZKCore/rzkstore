<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\AuditAdminMutation;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // WordPress theme/plugin clients call the public EDD-compatible
        // licensing API without browser CSRF cookies or tokens. Keep the
        // exemption limited to the root API dispatcher; admin routes retain CSRF.
        $middleware->validateCsrfTokens(except: ['/']);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'admin.audit' => AuditAdminMutation::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
