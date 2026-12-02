<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RegistrarLogSistema
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('log_sistema_inicio', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        // Read-only traffic is omitted unless it fails. Never store request data,
        // query strings, raw URLs or exception messages that may contain secrets.
        if ($request->isMethod('OPTIONS') || ($request->isMethod('GET') && $response->getStatusCode() < 400)) {
            return;
        }

        $status = $response->getStatusCode();
        $level = $status >= 500 ? 'error' : ($status >= 400 ? 'warning' : 'info');

        try {
            Log::channel('sistema')->log($level, 'Operacion API', [
                'usuario_id' => $request->user()?->getAuthIdentifier(),
                'metodo' => $request->method(),
                'ruta' => $request->route()?->uri() ?? 'ruta-no-encontrada',
                'estado' => $status,
                'duracion_ms' => round(max(0, microtime(true) - $request->attributes->get('log_sistema_inicio', microtime(true))) * 1000, 2),
            ]);
        } catch (\Throwable $e) {
            // Logging must never change the result of a completed operation.
            error_log('No se pudo escribir el log del sistema: '.$e::class);
        }
    }
}
