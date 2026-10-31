<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Red de seguridad: con APP_DEBUG=true un error muestra trazas, rutas
        // y variables internas a cualquiera. Si el servidor quedó en producción
        // con debug encendido por descuido, se apaga y se deja aviso en el log.
        if ($this->app->environment('production') && config('app.debug')) {
            config(['app.debug' => false]);
            Log::warning('APP_DEBUG estaba en true en producción; se desactivó. Corregí el .env del servidor.');
        }
    }
}
