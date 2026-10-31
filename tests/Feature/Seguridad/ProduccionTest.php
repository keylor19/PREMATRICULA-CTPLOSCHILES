<?php

namespace Tests\Feature\Seguridad;

use App\Providers\AppServiceProvider;
use Tests\TestCase;

/**
 * En producción el modo debug nunca debe quedar encendido, aunque el .env
 * del servidor lo diga por error.
 */
class ProduccionTest extends TestCase
{
    public function test_en_produccion_se_apaga_el_modo_debug(): void
    {
        config(['app.debug' => true]);
        $this->app->detectEnvironment(fn () => 'production');

        (new AppServiceProvider($this->app))->boot();

        $this->assertFalse(config('app.debug'));
    }

    public function test_en_desarrollo_se_respeta_el_modo_debug(): void
    {
        config(['app.debug' => true]);
        $this->app->detectEnvironment(fn () => 'local');

        (new AppServiceProvider($this->app))->boot();

        $this->assertTrue(config('app.debug'));
    }
}
