<?php

namespace Database\Seeders;

use App\Models\UnidadMedida;
use Illuminate\Database\Seeder;

/** Catálogo de unidades de medida del sistema (no tiene pantalla de gestión). */
class UnidadMedidaSeeder extends Seeder
{
    public function run(): void
    {
        $unidades = [
            ['nombre' => 'Bolsa 50kg', 'simbolo' => 'bolsa', 'tipo' => 'peso'],
            ['nombre' => 'Bolsa 30kg', 'simbolo' => 'bolsa_30', 'tipo' => 'peso'],
            ['nombre' => 'Bolsa 25kg', 'simbolo' => 'bolsa_25', 'tipo' => 'peso'],
            ['nombre' => 'Kilogramo', 'simbolo' => 'kg', 'tipo' => 'peso'],
            ['nombre' => 'Metro', 'simbolo' => 'm', 'tipo' => 'longitud'],
            ['nombre' => 'Metro Cuadrado', 'simbolo' => 'm2', 'tipo' => 'area'],
            ['nombre' => 'Metro Cúbico', 'simbolo' => 'm3', 'tipo' => 'volumen'],
            ['nombre' => 'Pieza', 'simbolo' => 'pza', 'tipo' => 'unidad'],
            ['nombre' => 'Litro', 'simbolo' => 'L', 'tipo' => 'volumen'],
            ['nombre' => 'Galón', 'simbolo' => 'gal', 'tipo' => 'volumen'],
            ['nombre' => 'Balde 20L', 'simbolo' => 'balde', 'tipo' => 'volumen'],
            ['nombre' => 'Varilla 12m', 'simbolo' => 'varilla_12', 'tipo' => 'longitud'],
            ['nombre' => 'Varilla 6m', 'simbolo' => 'varilla_6', 'tipo' => 'longitud'],
            ['nombre' => 'Varilla', 'simbolo' => 'varilla', 'tipo' => 'longitud'],
            ['nombre' => 'Lámina', 'simbolo' => 'lamina', 'tipo' => 'unidad'],
            ['nombre' => 'Caja', 'simbolo' => 'caja', 'tipo' => 'unidad'],
        ];

        foreach ($unidades as $u) {
            UnidadMedida::firstOrCreate(['simbolo' => $u['simbolo']], $u);
        }
    }
}
