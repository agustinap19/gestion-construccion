<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogSistemaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->estado === 'activo' && ($user->es_admin_central ||
            in_array($user->rol?->nombre, ['super_admin', 'gerente'], true)), 403,
            'Solo el administrador central o gerente puede consultar los logs.');

        $filters = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'nivel' => ['nullable', 'in:info,warning,error'],
            'buscar' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $date = $filters['fecha'] ?? now('America/La_Paz')->format('Y-m-d');
        $path = storage_path("logs/sistema-{$date}.log");
        $entries = [];
        $truncated = false;
        if (is_file($path)) {
            $file = fopen($path, 'rb');
            abort_if($file === false, 503, 'No se pudo leer el archivo de logs.');
            try {
                // Bound memory and I/O even for busy servers.
                $size = fstat($file)['size'];
                $limit = 2 * 1024 * 1024;
                if ($size > $limit) {
                    $truncated = true;
                    fseek($file, -$limit, SEEK_END);
                    fgets($file); // Discard the partial first record.
                }
                while (($line = fgets($file)) !== false) {
                    $entry = json_decode($line, true);
                    if (! is_array($entry) || ! isset($entry['datetime'], $entry['level_name'])) {
                        continue;
                    }
                    $context = $entry['context'] ?? [];
                    // Explicit allowlist: the viewer never exposes arbitrary log context.
                    $row = [
                        'fecha' => $entry['datetime'],
                        'nivel' => strtolower($entry['level_name']),
                        'usuario_id' => $context['usuario_id'] ?? null,
                        'metodo' => $context['metodo'] ?? '',
                        'ruta' => $context['ruta'] ?? '',
                        'estado' => $context['estado'] ?? null,
                        'duracion_ms' => $context['duracion_ms'] ?? null,
                    ];
                    if (! empty($filters['nivel']) && $row['nivel'] !== $filters['nivel']) {
                        continue;
                    }
                    if (! empty($filters['buscar']) && mb_stripos(implode(' ', $row), $filters['buscar']) === false) {
                        continue;
                    }
                    $entries[] = $row;
                }
            } finally {
                fclose($file);
            }
        }

        $page = (int) ($filters['page'] ?? 1);
        $perPage = (int) ($filters['per_page'] ?? 25);

        return response()->json([
            'data' => array_slice(array_reverse($entries), ($page - 1) * $perPage, $perPage),
            'meta' => [
                'current_page' => $page,
                'last_page' => max(1, (int) ceil(count($entries) / $perPage)),
                'total' => count($entries),
                'truncado' => $truncated,
                'fecha' => $date,
            ],
        ]);
    }
}
