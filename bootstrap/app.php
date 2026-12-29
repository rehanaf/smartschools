<?php

use App\Http\Middleware\EnsurePortalAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai reverse proxy (Cloudflare Tunnel / Apache) agar skema HTTPS
        // dari X-Forwarded-Proto dipakai saat membuat URL aset & form.
        $middleware->trustProxies(at: '*');

        // Tamu yang membuka panel admin diarahkan ke halaman masuk kustom.
        $middleware->redirectGuestsTo(fn () => route('admin.login'));

        $middleware->alias([
            'portal.auth' => EnsurePortalAuthenticated::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
