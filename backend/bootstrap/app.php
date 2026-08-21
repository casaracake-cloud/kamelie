<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Inertia procesa las navegaciones internas, los errores de formulario
        // y las redirecciones posteriores al inicio de sesión.
        $middleware->web(append: [
            \Inertia\Middleware::class,
        ]);

        // Caddy termina HTTPS antes de Nginx/PHP; confiar en sus cabeceras
        // permite que Laravel genere URLs seguras en producción.
        $middleware->trustProxies(at: '*');
        $middleware->statefulApi();
        $middleware->alias([
            'permission' => \App\Http\Middleware\EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
