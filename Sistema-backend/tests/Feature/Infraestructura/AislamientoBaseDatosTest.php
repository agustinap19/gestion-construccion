<?php

namespace Tests\Feature\Infraestructura;

use Tests\TestCase;

/**
 * Garantiza que las pruebas nunca corran contra la base de desarrollo o producción.
 * No usa RefreshDatabase a propósito: solo lee la configuración.
 */
class AislamientoBaseDatosTest extends TestCase
{
    public function test_las_pruebas_usan_la_base_de_pruebas(): void
    {
        $conexion = config('database.default');

        $this->assertSame('testing', app()->environment());
        $this->assertSame('cakanagf_test', config("database.connections.{$conexion}.database"));
        $this->assertSame('array', config('cache.default'));
    }
}
