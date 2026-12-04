<?php

use App\Http\Middleware\EnsureAdministrador;
use App\Http\Middleware\EnsureDocente;
use App\Http\Middleware\EnsurePuedeGestionarAuxiliares;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$basePath = dirname(__DIR__);

// En la UMSS, Vite debe resolver los assets desde public_html en vez de public.
$publicPath = is_dir($basePath.'/public_html') ? $basePath.'/public_html' : $basePath.'/public';

$app = Application::configure(basePath: $basePath)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'docente' => EnsureDocente::class,
            'administrador' => EnsureAdministrador::class,
            'puede-gestionar-auxiliares' => EnsurePuedeGestionarAuxiliares::class,
        ]);

        // El proxy HTTPS permite validar correctamente los enlaces firmados (HU 27).
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

$app->usePublicPath($publicPath);
$app->instance('path.public', $publicPath);

return $app;
