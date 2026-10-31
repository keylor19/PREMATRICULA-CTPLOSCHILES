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
        ]);

        // Cada módulo manda a su propio login y, si ya se entró, a su inicio.
        $esBecas = fn (Request $request) => $request->is('becas', 'becas/*');
        $middleware->redirectGuestsTo(fn (Request $request) => $esBecas($request) ? route('becas.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $esBecas($request) ? route('becas.index') : route('dashboard'));

        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();