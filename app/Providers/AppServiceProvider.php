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
        // El sitio corre como www-data y la cola de correos (cron) / tinker
        // como otro usuario. Si comparten la carpeta de vistas compiladas,
        // al cambiar una plantilla uno no puede actualizar lo que compiló el
        // otro (touch() → "Operation not permitted") y el sitio da error 500.
        // Por eso los procesos de consola compilan en su propia carpeta.
        if ($this->app->runningInConsole()) {
            $comando = $_SERVER['argv'][1] ?? '';
            if (str_starts_with($comando, 'queue:') || str_starts_with($comando, 'schedule:') || $comando === 'tinker') {
                config(['view.compiled' => storage_path('framework/views-cola')]);
            }
        }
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
