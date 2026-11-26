<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas corren en el servidor de producción: nunca deben
        // escribir en storage/app real (creaban carpetas que www-data no
        // podía usar). Cada prueba usa discos temporales.
        Storage::fake('local');
        Storage::fake('public');
    }
}
