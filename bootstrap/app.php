<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\AuditAdminMutation;
use App\Http\Middleware\SetAdminLocale;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // WordPress theme/plugin clients call the public EDD-compatible
        // licensing API without browser CSRF cookies or tokens. These two
        // public dispatch paths remain rate limited; admin routes retain CSRF.
        $middleware->validateCsrfTokens(except: ['/', '/license-api']);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'admin.audit' => AuditAdminMutation::class,
            'admin.locale' => SetAdminLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
