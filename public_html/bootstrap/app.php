<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        // ── Middlewares globais do grupo "web" ────────────────────────────
        // ResolveTenant roda em toda requisição autenticada web
        $middleware->web(append: [
            \App\Http\Middleware\ResolveTenant::class,
        ]);

        // ── Aliases de middleware ─────────────────────────────────────────
        // Registra os aliases usados nas rotas com ->middleware('alias')
        $middleware->alias([
            'tenant'         => \App\Http\Middleware\ResolveTenant::class,
            'permissao'      => \App\Http\Middleware\CheckPermission::class,
            'throttle-login' => \App\Http\Middleware\LoginThrottle::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
