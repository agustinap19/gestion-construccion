<?php
namespace Tests\Feature\Backups;
use App\Jobs\GenerarBackupJob;
use App\Models\Backup;
use App\Models\Rol;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use ZipArchive;

class BackupsTest extends TestCase
{
    private \PDO $admin;
    private string $database;
    private string $root;
    protected function setUp(): void {
        parent::setUp();
        $this->admin = DB::connection('mysql')->getPdo();
        $this->database = 'backup_test_'.bin2hex(random_bytes(6));
        $this->admin->exec('CREATE DATABASE `'.$this->database.'` CHARACTER SET utf8mb4');
        config(['database.default' => 'mysql', 'database.connections.mysql.database' => $this->database,
            'database.connections.mysql.url' => null]);
        DB::purge('mysql');
        $this->root = sys_get_temp_dir().'/'.$this->database;
        File::ensureDirectoryExists($this->root.'/public');
        config(['backups.directory' => $this->root.'/backups', 'backups.sources' => ['archivos' => $this->root.'/public'],
            'cache.default' => 'array', 'backups.mysqldump' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump')]);
        foreach (['0001_01_01_000000_create_users_table.php', '0001_01_01_000010_create_roles_table.php',
            '2026_10_15_000001_create_backups_table.php', '2026_10_15_000002_add_backup_lifecycle.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
    }
    protected function tearDown(): void {
        DB::disconnect('mysql');
        if (isset($this->database) && preg_match('/^backup_test_[a-f0-9]+$/', $this->database)) {
            $this->admin->exec('DROP DATABASE IF EXISTS `'.$this->database.'`');
            $this->admin->exec('DROP DATABASE IF EXISTS `'.$this->database.'_restore`');
        }
        if (isset($this->root)) { File::deleteDirectory($this->root); }
        parent::tearDown();
    }
    private function usuario(string $role): User {
        $rol = Rol::firstOrCreate(['nombre' => $role], ['nombre_visible' => $role, 'estado' => 'activo', 'es_sistema' => true]);
        return User::create(['nombre' => 'Prueba', 'apellido_paterno' => 'Backups', 'email' => uniqid().'@test.invalid',
            'password' => 'Test12345!', 'rol_id' => $rol->id, 'estado' => 'activo', 'debe_cambiar_password' => false]);
    }
    public function test_permisos_y_encolado_para_administrador_y_gerente(): void {
        $this->getJson('/api/backups')->assertUnauthorized();
        foreach (['tecnico_campo', 'administrador_proyecto'] as $role) {
            Sanctum::actingAs($this->usuario($role));
            $this->getJson('/api/backups')->assertForbidden();
            $this->postJson('/api/backups')->assertForbidden();
            $this->getJson('/api/backups/1/descargar')->assertForbidden();
            $this->deleteJson('/api/backups/1')->assertForbidden();
        }
        Queue::fake();
        foreach (['super_admin', 'gerente'] as $role) {
            Sanctum::actingAs($this->usuario($role));
            $this->postJson('/api/backups')->assertAccepted()->assertJsonPath('data.estado', 'pendiente');
            $this->getJson('/api/backups')->assertOk()->assertJsonPath('data.0.generado_por', 'Prueba Backups')
                ->assertJsonPath('programacion.timezone', 'America/La_Paz');
        }
        Queue::assertPushed(GenerarBackupJob::class, 2);
    }
    public function test_zip_incluye_archivos_grandes_y_sql_restaurable(): void {
        Schema::create('datos_prueba', fn($t) => [$t->id(), $t->text('texto')]);
        DB::table('datos_prueba')->insert(['texto' => "Texto con tildes: construcción y 'comillas' ".chr(0)]);
        $file = fopen($this->root.'/public/grande.bin', 'wb');
        ftruncate($file, 51 * 1024 * 1024); fclose($file);
        $service = app(BackupService::class);
        $backup = $service->crear('manual'); $service->generar($backup);
        $backup->refresh(); $this->assertSame('completado', $backup->estado);
        $zip = new ZipArchive(); $this->assertTrue($zip->open($service->ruta($backup)) === true);
        $this->assertSame(51 * 1024 * 1024, $zip->statName('archivos/grande.bin')['size']);
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $sql = $zip->getFromName('database.sql');
        $this->assertSame(hash('sha256', $sql), $manifest['database_sha256']); $zip->close();
        $restore = $this->database.'_restore';
        $this->admin->exec('CREATE DATABASE `'.$restore.'` CHARACTER SET utf8mb4');
        $c = DB::connection()->getConfig();
        $pdo = new \PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$restore.';charset=utf8mb4', $c['username'], $c['password']);
        $pdo->exec($sql);
        $this->assertSame(DB::table('datos_prueba')->value('texto'), $pdo->query('SELECT texto FROM datos_prueba')->fetchColumn());
    }
    public function test_fallo_no_publica_zip_ni_elimina_copias_previas(): void {
        $service = app(BackupService::class);
        $old = $service->crear('manual'); $old->update(['estado' => 'completado']);
        config(['backups.mysqldump' => $this->root.'/ejecutable_inexistente', 'backups.retention.manual' => 1]);
        $new = $service->crear('manual');
        try { $service->generar($new); $this->fail('Debio fallar el volcado.'); }
        catch (\RuntimeException $e) { }
        $this->assertSame('fallido', $new->fresh()->estado);
        $this->assertFalse(is_file($service->ruta($new)));
        $this->assertCount(0, glob($this->root.'/backups/.tmp-*'));
        $this->assertNotNull($old->fresh());
    }
    public function test_retencion_separa_manuales_y_semanales_y_no_colisiona_nombres(): void {
        config(['backups.retention.manual' => 1]);
        $s = app(BackupService::class);
        $old = $s->crear('manual'); $old->update(['estado' => 'completado']);
        $automatic = $s->crear('automatico', null, '2026-10-11'); $automatic->update(['estado' => 'completado']);
        $new = $s->crear('manual'); $s->generar($new);
        $this->assertNull($old->fresh());
        $this->assertNotNull($automatic->fresh());
        $this->assertNotSame($old->nombre_archivo, $new->nombre_archivo);
        $this->assertSame($automatic->id, $s->crear('automatico', null, '2026-10-11')->id);
    }
    public function test_descarga_verifica_integridad_y_bloquea_borrado_pendiente(): void {
        Sanctum::actingAs($user = $this->usuario('gerente'));
        $s = app(BackupService::class); $b = $s->crear('manual', $user->id);
        $this->getJson('/api/backups/'.$b->id.'/descargar')->assertConflict();
        $this->deleteJson('/api/backups/'.$b->id)->assertConflict();
        $s->generar($b);
        $this->get('/api/backups/'.$b->id.'/descargar')->assertOk()->assertDownload($b->nombre_archivo);
        file_put_contents($s->ruta($b), 'corrupto');
        $this->getJson('/api/backups/'.$b->id.'/descargar')->assertConflict();
        $this->deleteJson('/api/backups/'.$b->id)->assertOk();
        $this->assertFalse(is_file($s->ruta($b)));
    }
    public function test_programacion_bolivia_y_copia_semanal_idempotente(): void {
        $events = app(\Illuminate\Console\Scheduling\Schedule::class)->events();
        $event = collect($events)->first(fn($e) => str_contains($e->command ?? '', 'backup:generar --tipo=automatico') && !str_contains($e->command, '--pendiente'));
        $this->assertNotNull($event);
        $this->assertSame('America/La_Paz', $event->timezone);
        $this->assertSame('0 0 * * 0', $event->expression);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-18 04:00:00', 'UTC'));
        $this->assertTrue($event->isDue($this->app));
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-18 00:00:00', 'UTC'));
        $this->assertFalse($event->isDue($this->app));
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-19 15:00:00', 'UTC'));
        $this->artisan('backup:generar', ['--tipo' => 'automatico', '--pendiente' => true])->assertSuccessful();
        $this->artisan('backup:generar', ['--tipo' => 'automatico', '--pendiente' => true])->assertSuccessful();
        $this->assertSame(1, Backup::where('semana_programada', '2026-10-18')->where('estado', 'completado')->count());
        $this->travelBack();
    }
    public function test_no_permite_rutas_fuera_del_directorio(): void {
        $s = app(BackupService::class); $b = $s->crear('manual');
        $b->ruta = 'backups/../../.env';
        $this->expectException(\RuntimeException::class); $s->ruta($b);
    }
}