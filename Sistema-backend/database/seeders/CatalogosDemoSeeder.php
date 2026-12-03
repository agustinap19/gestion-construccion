<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Catálogos de demostración para probar el sistema: no son datos reales de la empresa.
 * Uso: ./sistema.sh sembrar-demo
 */
class CatalogosDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ZonaGeograficaSeeder::class,
            EntidadEstatalSeeder::class,
            CompetenciaSeeder::class,
            PlantillaChecklistSeeder::class,
            MaterialSeeder::class,
            CategoriasConstructivasSeeder::class,
            ItemsConstructivosSeeder::class,
            PlantillasConstructivasSeeder::class,
            TipoViviendaSeeder::class, // requiere las plantillas constructivas
        ]);
    }
}
