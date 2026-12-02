<?php
namespace App\Jobs;
use App\Models\Backup;
use App\Services\BackupService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Throwable;

class GenerarBackupJob implements ShouldQueue
{
    use Queueable;
    public int $tries = 20;
    public int $timeout = 1500;
    public bool $failOnTimeout = true;
    public function __construct(public int $backupId) {
        $this->onConnection('backups')->onQueue('backups');
    }
    public function handle(BackupService $service): void {
        $backup = Backup::find($this->backupId);
        if (!$backup || in_array($backup->estado, ['completado', 'fallido'])) { return; }
        try { $service->generar($backup); }
        catch (LockTimeoutException $e) { $this->release(60); }
    }
    public function failed(?Throwable $exception): void {
        $backup = Backup::find($this->backupId);
        if ($backup && $backup->estado !== 'completado') { app(BackupService::class)->fallar($backup); }
    }
}