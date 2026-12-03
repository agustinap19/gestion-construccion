<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Proyecto;
use App\Models\Personal;
use App\Models\Almacen;
use App\Models\Activo;
use App\Models\AsignacionActivo;
use App\Models\Vivienda;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function general()
    {
        // 1. Proyectos
        // Estados reales: formulacion, licitacion, adjudicado, en_ejecucion, pausado, finalizado, cancelado
        $proyectosActivos = Proyecto::whereIn('estado', ['en_ejecucion', 'adjudicado', 'pausado'])->count();
        $proyectosCompletados = Proyecto::where('estado', 'finalizado')->count();
        $totalProyectos = Proyecto::count();
        
        // Sumar montos contractuales (usando el accessor o columna directa si existe)
        // Ya que getMontoContractualEfectivoAttribute es al vuelo, usamos un sum simple de las columnas base para rapidez en DB
        $presupuestoTotal = Proyecto::sum('monto_contractual') + Proyecto::whereNull('monto_contractual')->sum('monto_contrato');
        
        $proyectosRecientes = Proyecto::orderBy('created_at', 'desc')->take(5)->get(['id', 'nombre', 'estado', 'avance_fisico']);

        // Data para Torta de Proyectos
        $distribucionProyectos = [
            ['name' => 'En Ejecución', 'value' => Proyecto::where('estado', 'en_ejecucion')->count()],
            ['name' => 'Adjudicados', 'value' => Proyecto::where('estado', 'adjudicado')->count()],
            ['name' => 'Pausados', 'value' => Proyecto::where('estado', 'pausado')->count()],
            ['name' => 'Formulación', 'value' => Proyecto::whereIn('estado', ['formulacion', 'licitacion'])->count()],
            ['name' => 'Finalizados', 'value' => Proyecto::where('estado', 'finalizado')->count()],
        ];

        // 2. Personal
        $personalActivo = Personal::where('estado_laboral', 'activo')->count();
        $personalVacaciones = Personal::where('estado_laboral', 'vacaciones')->count();
        
        // 3. Almacenes & Materiales
        $totalAlmacenes = Almacen::where('estado', 'activo')->count();
        
        // 4. Activos / Maquinaria
        $activosDisponibles = Activo::where('estado', 'disponible')->count();
        $activosEnUso = Activo::where('estado', 'en_uso')->count();
        $activosMantenimiento = Activo::where('estado', 'mantenimiento')->count();

        // Data para Torta de Activos
        $distribucionActivos = [
            ['name' => 'Disponibles', 'value' => $activosDisponibles],
            ['name' => 'En Uso', 'value' => $activosEnUso],
            ['name' => 'En Mantenimiento', 'value' => $activosMantenimiento],
        ];

        // 5. Viviendas (Avance General)
        $totalViviendas = Vivienda::count();
        $viviendasCompletadas = Vivienda::where('estado', 'entregada')->count();

        return response()->json([
            'status' => 'success',
            'data' => [
                'kpis' => [
                    'proyectos' => [
                        'activos' => $proyectosActivos,
                        'completados' => $proyectosCompletados,
                        'total' => $totalProyectos,
                        'presupuesto_total' => $presupuestoTotal
                    ],
                    'personal' => [
                        'activo' => $personalActivo,
                        'vacaciones' => $personalVacaciones
                    ],
                    'almacenes' => [
                        'total' => $totalAlmacenes
                    ],
                    'activos' => [
                        'disponibles' => $activosDisponibles,
                        'en_uso' => $activosEnUso,
                        'mantenimiento' => $activosMantenimiento
                    ],
                    'viviendas' => [
                        'total' => $totalViviendas,
                        'completadas' => $viviendasCompletadas
                    ]
                ],
                'charts' => [
                    'proyectos_pie' => array_values(array_filter($distribucionProyectos, fn($item) => $item['value'] > 0)),
                    'activos_pie' => array_values(array_filter($distribucionActivos, fn($item) => $item['value'] > 0)),
                ],
                'map_markers' => Proyecto::whereNotNull('latitud')
                                    ->whereNotNull('longitud')
                                    ->whereIn('estado', ['en_ejecucion', 'adjudicado', 'pausado'])
                                    ->get(['id', 'nombre', 'estado', 'avance_fisico', 'latitud', 'longitud']),
                'proyectos_recientes' => $proyectosRecientes,
                'proximos_eventos' => $this->proximosEventos(),
            ]
        ]);
    }

    /**
     * Eventos reales de los próximos 30 días (y los vencidos de los últimos 30 que siguen abiertos):
     * fin de fases y obras, cobros pendientes, mantenimientos programados y devoluciones de activos.
     */
    private function proximosEventos(int $limite = 10): array
    {
        $hoy   = Carbon::today();
        $desde = $hoy->copy()->subDays(30)->toDateString();
        $hasta = $hoy->copy()->addDays(30)->toDateString();
        $eventos = collect();

        $eventos = $eventos->merge(
            DB::table('fases_proyecto as f')
                ->join('proyectos as p', 'p.id', '=', 'f.proyecto_id')
                ->whereNull('f.deleted_at')->whereNull('p.deleted_at')
                ->whereIn('f.estado', ['pendiente', 'en_progreso'])
                ->whereBetween('f.fecha_fin_planificada', [$desde, $hasta])
                ->get(['f.fecha_fin_planificada as fecha', 'f.nombre', 'p.nombre as proyecto', 'p.id as proyecto_id'])
                ->map(fn ($r) => ['categoria' => 'fase', 'titulo' => "Fin planificado de la fase {$r->nombre}", 'detalle' => $r->proyecto, 'fecha' => $r->fecha, 'proyecto_id' => $r->proyecto_id])
        );

        $eventos = $eventos->merge(
            DB::table('proyectos')
                ->whereNull('deleted_at')
                ->whereIn('estado', ['adjudicado', 'en_ejecucion', 'pausado'])
                ->whereBetween('fecha_fin_planificada', [$desde, $hasta])
                ->get(['fecha_fin_planificada as fecha', 'nombre', 'id'])
                ->map(fn ($r) => ['categoria' => 'proyecto', 'titulo' => 'Fin de obra planificado', 'detalle' => $r->nombre, 'fecha' => $r->fecha, 'proyecto_id' => $r->id])
        );

        $eventos = $eventos->merge(
            DB::table('hitos_cobro_proyecto as h')
                ->join('proyectos as p', 'p.id', '=', 'h.proyecto_id')
                ->whereNull('h.deleted_at')->whereNull('p.deleted_at')
                ->whereIn('h.estado', ['planificado', 'listo_para_cobro'])
                ->whereBetween('h.fecha_planificada', [$desde, $hasta])
                ->get(['h.fecha_planificada as fecha', 'h.nombre', 'h.estado', 'p.nombre as proyecto', 'p.id as proyecto_id'])
                ->map(fn ($r) => ['categoria' => $r->estado === 'listo_para_cobro' ? 'cobro_listo' : 'cobro', 'titulo' => "Cobro: {$r->nombre}", 'detalle' => $r->proyecto, 'fecha' => $r->fecha, 'proyecto_id' => $r->proyecto_id])
        );

        $eventos = $eventos->merge(
            DB::table('mantenimientos_activo as m')
                ->join('activos as a', 'a.id', '=', 'm.activo_id')
                ->whereNull('a.deleted_at')
                ->whereIn('m.estado', ['programado', 'vencido'])
                ->whereBetween('m.fecha_programada', [$desde, $hasta])
                ->get(['m.fecha_programada as fecha', 'm.tipo', 'a.nombre', 'a.codigo'])
                ->map(fn ($r) => ['categoria' => 'mantenimiento', 'titulo' => "Mantenimiento {$r->tipo}", 'detalle' => "{$r->codigo} · {$r->nombre}", 'fecha' => $r->fecha, 'proyecto_id' => null])
        );

        $eventos = $eventos->merge(
            DB::table('actas_entrega_activo as ae')
                ->join('activos as a', 'a.id', '=', 'ae.activo_id')
                ->whereNull('a.deleted_at')
                ->where('ae.estado', 'entregada')
                ->whereNull('ae.fecha_devolucion_real')
                ->whereBetween('ae.fecha_devolucion_estimada', [$desde, $hasta])
                ->get(['ae.fecha_devolucion_estimada as fecha', 'a.nombre', 'a.codigo'])
                ->map(fn ($r) => ['categoria' => 'devolucion', 'titulo' => 'Devolución de activo', 'detalle' => "{$r->codigo} · {$r->nombre}", 'fecha' => $r->fecha, 'proyecto_id' => null])
        );

        return $eventos
            ->map(fn ($e) => $e + ['vencido' => Carbon::parse($e['fecha'])->lt($hoy)])
            ->sortBy('fecha')
            ->take($limite)
            ->values()
            ->all();
    }
}
