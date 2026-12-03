<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Barrera de seguridad: muchas pruebas usan RefreshDatabase, que borra y recrea
     * la base. Si por configuración la conexión apunta a una base que no termina en
     * "_test", se aborta antes de tocar nada.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $conexion = $app['config']->get('database.default');
        $base     = (string) $app['config']->get("database.connections.{$conexion}.database");

        if (!str_ends_with($base, '_test')) {
            throw new \RuntimeException(
                "Pruebas abortadas: la base configurada es '{$base}' y debe terminar en '_test'. "
                . 'Revisa phpunit.xml (DB_DATABASE con <env> y <server> force="true").'
            );
        }

        return $app;
    }
}
