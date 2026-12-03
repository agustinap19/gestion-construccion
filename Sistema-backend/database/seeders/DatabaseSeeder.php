<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Siembra mínima del sistema: roles, permisos, catálogos del sistema y el
 * administrador inicial (ADMIN_EMAIL). No crea datos de construcción.
 *
 * Catálogos de demostración (materiales, biblioteca constructiva, tipologías,
 * zonas, entidades): `php artisan db:seed --class=CatalogosDemoSeeder`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolSeeder::class,
            PermisoSeeder::class,
            PermisosBloque3Seeder::class,
            PermisosBloque4Seeder::class,
            PermisosProyectoSeeder::class,
            PermisoAlmacenesSeeder::class,
            PermisoBibliotecaSeeder::class,
            PermisoActivosSeeder::class,
            PermisoActasSeeder::class,
            RolPermisoSeeder::class,

            TipoProyectoSeeder::class,
            UnidadMedidaSeeder::class,
            ConfiguracionSistemaSeeder::class,
            ConfiguracionPorcentajesPresupuestoSeeder::class,

            AdministradorInicialSeeder::class,
        ]);
    }
}
