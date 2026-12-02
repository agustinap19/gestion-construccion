<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Jobs\GenerarBackupJob;
use App\Models\Backup;
use App\Services\BackupService;
use Cron\CronExpression;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Throwable;

class BackupController extends Controller
{
    public function index() {
        $backups = Backup::with('generadoPor:id,nombre,apellido_paterno')->latest('id')->limit(100)->get();
        $next = (new CronExpression(config('backups.cron')))->getNextRunDate('now', 0, false, config('backups.timezone'));
        return response()->json(['status' => 'success', 'data' => $backups->map(fn($b) => $this->datos($b)),
            'total' => $backups->count(), 'programacion' => ['timezone' => config('backups.timezone'),
                'proxima_ejecucion' => $next->format(DATE_ATOM), 'retencion' => config('backups.retention')]]);
    }
    public function store(Request $request, BackupService $service) {
        $backup = $service->crear('manual', $request->user()->id);
        try { GenerarBackupJob::dispatch($backup->id); }
        catch (Throwable $e) { $service->fallar($backup); return response()->json(['message' => 'No se pudo encolar el backup.'], 503); }
        return response()->json(['status' => 'success', 'message' => 'Backup en cola.', 'data' => $this->datos($backup)], 202);
    }
    public function descargar(int $id, BackupService $service) {
        $backup = Backup::findOrFail($id);
        abort_unless($backup->estado === 'completado', 409, 'El backup aun no esta disponible.');
        $path = $service->ruta($backup);
        abort_unless(is_file($path) && !is_link($path), 404, 'El archivo ya no esta disponible.');
        abort_if($backup->sha256 && !hash_equals($backup->sha256, hash_file('sha256', $path)), 409, 'La copia no supero la verificacion de integridad.');
        return response()->download($path, $backup->nombre_archivo, ['Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store']);
    }
    public function destroy(int $id, BackupService $service) {
        try { $service->eliminar(Backup::findOrFail($id)); }
        catch (LockTimeoutException $e) { return response()->json(['message' => 'Hay una copia en proceso. Intenta al terminar.'], 409); }
        return response()->json(['status' => 'success', 'message' => 'Backup eliminado.']);
    }
    private function datos(Backup $b): array {
        return ['id' => $b->id, 'nombre_archivo' => $b->nombre_archivo, 'tipo' => $b->tipo,
            'estado' => $b->estado, 'error' => $b->error, 'sha256' => $b->sha256,
            'tamanio_bytes' => $b->tamanio_bytes, 'tamanio_formateado' => $b->tamanio_formateado,
            'existe' => $b->estado === 'completado' && $b->existe,
            'generado_por' => trim(($b->generadoPor?->nombre ?? '').' '.($b->generadoPor?->apellido_paterno ?? '')) ?: null,
            'created_at' => $b->created_at->toISOString(),
            'fecha_legible' => $b->created_at->timezone(config('backups.timezone'))->format('d/m/Y H:i')];
    }
}