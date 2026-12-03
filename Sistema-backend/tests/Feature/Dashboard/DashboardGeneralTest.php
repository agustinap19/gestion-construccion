<?php

namespace Tests\Feature\Dashboard;

use App\Models\EntidadEstatal;
use App\Models\FaseProyecto;
use App\Models\Proyecto;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** El dashboard general solo muestra datos reales: nada aleatorio ni de ejemplo. */
class DashboardGeneralTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        $rol = Rol::firstOrCreate(['nombre' => 'gerente'], ['nombre_visible' => 'Gerente', 'es_sistema' => true, 'estado' => 'activo']);

        return User::create([
            'nombre'                => 'Test',
            'apellido_paterno'      => 'Dashboard',
            'email'                 => 'dash-' . uniqid() . '@test.com',
            'password'              => bcrypt('password'),
            'rol_id'                => $rol->id,
            'estado'                => 'activo',
            'es_admin_central'      => true,
            'debe_cambiar_password' => false,
        ]);
    }

    private function proyecto(User $user, array $extra = []): Proyecto
    {
        $entidad = EntidadEstatal::create(['nombre' => 'Entidad ' . uniqid(), 'nivel' => 'municipal', 'estado' => 'activa']);

        return Proyecto::create(array_merge([
            'codigo'                   => 'PRJ-' . uniqid(),
            'nombre'                   => 'Proyecto Dashboard',
            'categoria'                => 'social',
            'estado'                   => 'en_ejecucion',
            'prioridad'                => 'media',
            'fecha_inicio_planificada' => Carbon::today()->subMonths(3)->toDateString(),
            'fecha_fin_planificada'    => Carbon::today()->addDays(10)->toDateString(),
            'entidad_estatal_id'       => $entidad->id,
            'creado_por_id'            => $user->id,
        ], $extra));
    }

    public function test_sin_datos_no_inventa_nada(): void
    {
        $res = $this->actingAs($this->usuario())->getJson('/api/dashboard/general');

        $res->assertOk()
            ->assertJsonMissingPath('data.tendencia_financiera')
            ->assertJsonPath('data.proximos_eventos', [])
            ->assertJsonPath('data.kpis.proyectos.total', 0);
    }

    public function test_es_determinista(): void
    {
        $user = $this->usuario();
        $this->proyecto($user);

        $a = $this->actingAs($user)->getJson('/api/dashboard/general')->json('data');
        $b = $this->actingAs($user)->getJson('/api/dashboard/general')->json('data');

        $this->assertSame($a, $b);
    }

    public function test_proximos_eventos_salen_de_la_base(): void
    {
        $user     = $this->usuario();
        $proyecto = $this->proyecto($user);

        FaseProyecto::create([
            'proyecto_id'           => $proyecto->id,
            'nombre'                => 'Obra gruesa',
            'orden'                 => 1,
            'estado'                => 'en_progreso',
            'fecha_fin_planificada' => Carbon::today()->subDays(2)->toDateString(),
        ]);
        FaseProyecto::create([
            'proyecto_id'           => $proyecto->id,
            'nombre'                => 'Fase terminada',
            'orden'                 => 2,
            'estado'                => 'completada',
            'fecha_fin_planificada' => Carbon::today()->addDays(3)->toDateString(),
        ]);
        // Fuera de la ventana de 30 días: no debe aparecer
        $this->proyecto($user, ['nombre' => 'Lejano', 'fecha_fin_planificada' => Carbon::today()->addDays(90)->toDateString()]);

        $eventos = $this->actingAs($user)->getJson('/api/dashboard/general')->assertOk()->json('data.proximos_eventos');

        $this->assertCount(2, $eventos);
        $this->assertSame('fase', $eventos[0]['categoria']);
        $this->assertTrue($eventos[0]['vencido']);
        $this->assertSame('proyecto', $eventos[1]['categoria']);
        $this->assertFalse($eventos[1]['vencido']);
        $this->assertSame('Proyecto Dashboard', $eventos[1]['detalle']);
    }
}
