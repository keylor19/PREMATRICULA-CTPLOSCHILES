<?php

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
        $middleware->alias([
            'admin' => \App\Http\Middleware\EsAdmin::class,
            'superadmin' => \App\Http\Middleware\EsSuperAdmin::class,
            'becas' => \App\Http\Middleware\PuedeGestionarBecas::class,
            'matriculas' => \App\Http\Middleware\GestionaMatriculas::class,
        ]);

        // Cada módulo manda a su propio login y, si ya se entró, a su inicio.
        $esBecas = fn (Request $request) => $request->is('becas', 'becas/*');
        $middleware->redirectGuestsTo(fn (Request $request) => $esBecas($request) ? route('becas.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $esBecas($request) ? route('becas.index') : route('dashboard'));

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->append(\App\Http\Middleware\NormalizarEspacios::class);

        // El sitio se publica con Cloudflare Tunnel: cloudflared se conecta a
        // nginx desde esta misma máquina y avisa en X-Forwarded-Proto que el
        // visitante entró por HTTPS. Confiar solo en localhost hace que
        // Laravel genere enlaces https:// (si no, el CSS y el JS se bloquean)
        // sin permitir que alguien de afuera falsifique esas cabeceras.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();