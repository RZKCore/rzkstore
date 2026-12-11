<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($request->session()->get('admin_locale', config('services.rzkstore.admin_locale', 'pt_BR')));

        return $next($request);
    }
}
