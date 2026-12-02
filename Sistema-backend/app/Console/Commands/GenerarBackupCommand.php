<?php
namespace App\Console\Commands;
use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;
class GenerarBackupCommand extends Command
{
    protected $signature = 'backup:generar {--tipo=manual} {--usuario=} {--pendiente : Recupera la copia semanal pendiente al encender el servidor}';
    protected $description = 'Genera y verifica un ZIP con SQL y archivos; los automaticos son idempotentes por semana.';
    public function handle(BackupService $service): int {
        $tipo = $this->option('tipo');
        if (!in_array($tipo, ['manual', 'automatico'], true)) { $this->error('Tipo invalido.'); return self::INVALID; }
        $semana = $tipo === 'automatico'
            ? now(config('backups.timezone'))->startOfWeek(0)->toDateString() : null;
        try {
            $backup = $service->crear($tipo, $this->option('usuario') ? (int) $this->option('usuario') : null, $semana);
            if ($backup->estado === 'completado') { $this->info('La copia semanal ya existe.'); return self::SUCCESS; }
            if ($this->option('pendiente') && !$backup->wasRecentlyCreated) {
                if ($backup->estado === 'fallido' && $backup->finalizado_at && now()->diffInMinutes($backup->finalizado_at, true) < 60) { return self::SUCCESS; }
                if ($backup->estado === 'procesando' && $backup->iniciado_at && now()->diffInMinutes($backup->iniciado_at, true) < 30) { return self::SUCCESS; }
            }
            $service->generar($backup);
            $this->info('Backup #'.$backup->id.' completado y verificado: '.$backup->nombre_archivo);
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('No se completo el backup. '.$e->getMessage());
            return self::FAILURE;
        }
    }
}