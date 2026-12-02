<?php
namespace App\Services;

use App\Models\Backup;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class BackupService
{
    public function crear(string $tipo, ?int $usuario = null, ?string $semana = null): Backup
    {
        if (!in_array($tipo, ['manual', 'automatico'], true)) {
            throw new RuntimeException('Tipo de backup invalido.');
        }
        $nombre = 'backup_'.now(config('backups.timezone'))->format('Y-m-d_H-i-s').'_'.$tipo.'_'.Str::uuid().'.zip';
        $attributes = ['nombre_archivo' => $nombre, 'ruta' => 'backups/'.$nombre,
            'tipo' => $tipo, 'generado_por_id' => $usuario, 'estado' => 'pendiente'];
        return $semana
            ? Backup::firstOrCreate(['semana_programada' => $semana], $attributes)
            : Backup::create($attributes);
    }

    public function generar(Backup $backup): void
    {
        $lock = Cache::store('file')->lock('backups:escritura', 1800);
        if (!$lock->get()) {
            throw new \Illuminate\Contracts\Cache\LockTimeoutException('Ya hay un backup en proceso.');
        }
        $work = null;
        $final = null;
        $etapa = 'preparacion';
        try {
            $backup->refresh();
            if ($backup->estado === 'completado') { return; }
            $backup->update(['estado' => 'procesando', 'error' => null, 'iniciado_at' => now(), 'finalizado_at' => null]);
            $root = config('backups.directory');
            File::ensureDirectoryExists($root, 0700);
            $work = $root.'/.tmp-'.Str::uuid();
            File::makeDirectory($work, 0700);
            $sql = $work.'/database.sql';
            $etapa = 'volcado_sql';
            $this->volcar($sql, $work);
            $etapa = 'compresion_y_verificacion';
            $zip = new ZipArchive();
            $partial = $work.'/backup.zip';
            if ($zip->open($partial, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException('No se pudo crear el ZIP.');
            }
            try {
                if (!$zip->addFile($sql, 'database.sql')) { throw new RuntimeException('No se pudo incluir el SQL.'); }
                $manifest = ['version' => 1, 'fecha' => now()->toIso8601String(),
                    'database_sha256' => hash_file('sha256', $sql), 'archivos' => []];
                foreach (config('backups.sources') as $prefix => $source) {
                    if (!is_dir($source)) { continue; }
                    $source = realpath($source);
                    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
                    foreach ($iterator as $file) {
                        if ($file->isLink()) { throw new RuntimeException('Un enlace simbolico requiere revision antes del backup.'); }
                        if (!$file->isFile()) { continue; }
                        $real = $file->getRealPath();
                        if (!$real || !is_readable($real)) { throw new RuntimeException('Hay un archivo que no se puede leer.'); }
                        $relative = $prefix.'/'.str_replace('\\', '/', substr($real, strlen($source) + 1));
                        if (!$zip->addFile($real, $relative)) { throw new RuntimeException('No se pudo incluir un archivo.'); }
                        $manifest['archivos'][$relative] = ['bytes' => $file->getSize(), 'sha256' => hash_file('sha256', $real)];
                    }
                }
                if (!$zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) {
                    throw new RuntimeException('No se pudo incluir el manifiesto.');
                }
            } finally {
                if (!$zip->close()) { throw new RuntimeException('No se pudo finalizar el ZIP.'); }
            }
            $check = new ZipArchive();
            if ($check->open($partial, ZipArchive::CHECKCONS) !== true) { throw new RuntimeException('ZIP invalido.'); }
            try {
                $stream = $check->getStream('database.sql');
                if (!$stream) { throw new RuntimeException('SQL ausente del ZIP.'); }
                $hash = hash_init('sha256');
                hash_update_stream($hash, $stream);
                fclose($stream);
                if (hash_final($hash) !== $manifest['database_sha256']) { throw new RuntimeException('SQL incompleto.'); }
                foreach ($manifest['archivos'] as $entry => $metadata) {
                    $stream = $check->getStream($entry);
                    if (!$stream) { throw new RuntimeException('Archivo ausente del ZIP.'); }
                    $hash = hash_init('sha256');
                    hash_update_stream($hash, $stream);
                    fclose($stream);
                    if (hash_final($hash) !== $metadata['sha256']) { throw new RuntimeException('Archivo modificado durante el backup.'); }
                }
            } finally { $check->close(); }
            $final = $this->ruta($backup);
            if (!rename($partial, $final)) { throw new RuntimeException('No se pudo publicar el backup.'); }
            @chmod($final, 0600);
            $backup->update(['estado' => 'completado', 'tamanio_bytes' => filesize($final),
                'sha256' => hash_file('sha256', $final), 'finalizado_at' => now()]);
            Log::info('Backup completado', ['backup_id' => $backup->id, 'tipo' => $backup->tipo]);
            try { $this->rotar($backup->tipo); }
            catch (Throwable $e) { Log::error('No se pudo aplicar retencion de backups', ['backup_id' => $backup->id]); }
        } catch (Throwable $e) {
            if ($final && is_file($final)) { @unlink($final); }
            Log::error('Error al generar backup', ['backup_id' => $backup->id, 'etapa' => $etapa, 'clase' => get_class($e)]);
            $this->fallar($backup);
            throw $e;
        } finally {
            if ($work && is_dir($work)) { File::deleteDirectory($work); }
            $lock->release();
        }
    }

    protected function volcar(string $sql, string $work): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql') { throw new RuntimeException('El backup requiere MySQL o MariaDB.'); }
        $c = $connection->getConfig();
        $quote = fn($value) => '"'.str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], (string) $value).'"';
        $credentials = $work.'/client.cnf';
        $text = "[client]\nuser=".$quote($c['username'])."\npassword=".$quote($c['password'] ?? '')."\nhost=".$quote($c['host'])."\nport=".(int) $c['port']."\n";
        if (!empty($c['unix_socket'])) { $text .= 'socket='.$quote($c['unix_socket'])."\n"; }
        if (file_put_contents($credentials, $text) === false) { throw new RuntimeException('No se pudo preparar el volcado.'); }
        @chmod($credentials, 0600);
        try {
            $process = new Process([config('backups.mysqldump'), '--defaults-extra-file='.$credentials,
                '--single-transaction', '--quick', '--routines', '--events', '--triggers', '--hex-blob',
                '--no-tablespaces', '--default-character-set=utf8mb4', '--result-file='.$sql, $c['database']]);
            $process->setTimeout(config('backups.timeout'));
            $process->run();
            if (!$process->isSuccessful() || !is_file($sql) || filesize($sql) === 0) {
                // No volcar stdout/stderr: pueden incluir datos de conexion o datos SQL.
                throw new RuntimeException('Fallo mysqldump. Comprueba el ejecutable, la conexion y los permisos de MySQL.');
            }
        } finally { @unlink($credentials); }
    }

    public function ruta(Backup $backup): string
    {
        $filename = $backup->nombre_archivo;
        if (!preg_match('/^backup_[a-zA-Z0-9_.-]+\.zip$/D', $filename) || $backup->ruta !== 'backups/'.$filename) {
            throw new RuntimeException('Ruta de backup invalida.');
        }
        return config('backups.directory').DIRECTORY_SEPARATOR.$filename;
    }

    public function fallar(Backup $backup): void
    {
        $backup->update(['estado' => 'fallido', 'error' => 'No se pudo completar la copia. Revisa el ejecutable mysqldump, los permisos y el espacio disponible.', 'finalizado_at' => now()]);
        Log::error('Backup fallido', ['backup_id' => $backup->id]);
    }

    public function eliminar(Backup $backup): void
    {
        $lock = Cache::store('file')->lock('backups:escritura', 1800);
        if (!$lock->get()) { throw new \Illuminate\Contracts\Cache\LockTimeoutException(); }
        try {
            $backup->refresh();
            if (in_array($backup->estado, ['pendiente', 'procesando'])) { throw new \Illuminate\Contracts\Cache\LockTimeoutException(); }
            $this->borrar($backup);
        } finally { $lock->release(); }
    }

    private function borrar(Backup $backup): void
    {
        $path = $this->ruta($backup);
        if (is_link($path)) { throw new RuntimeException('Ruta no permitida.'); }
        if (is_file($path) && !unlink($path)) { throw new RuntimeException('No se pudo eliminar el archivo.'); }
        $id = $backup->id;
        $backup->delete();
        Log::info('Backup eliminado', ['backup_id' => $id, 'usuario_id' => auth()->id()]);
    }

    private function rotar(string $tipo): void
    {
        $keep = max(1, (int) config('backups.retention.'.$tipo));
        $ids = Backup::where('tipo', $tipo)->where('estado', 'completado')
            ->orderByDesc('id')->skip($keep)->take(10000)->pluck('id');
        foreach (Backup::whereIn('id', $ids)->get() as $backup) { $this->borrar($backup); }
    }
}