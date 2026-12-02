<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class AutorizarBackups
{
    public function handle(Request $request, Closure $next) {
        $user = $request->user();
        abort_unless($user && $user->estado === 'activo' && ($user->es_admin_central ||
            in_array($user->rol?->nombre, ['super_admin', 'gerente'], true)), 403, 'Solo el administrador central o gerente puede gestionar backups.');
        return $next($request);
    }
}