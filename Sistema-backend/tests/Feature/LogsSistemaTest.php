<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\LogSistemaController;
use App\Http\Middleware\RegistrarLogSistema;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class LogsSistemaTest extends TestCase
{
    private string $temporaryStorage;

    private string $originalStorage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalStorage = storage_path();
        $this->temporaryStorage = sys_get_temp_dir().'/sistema-logs-test-'.bin2hex(random_bytes(6));
        mkdir($this->temporaryStorage.'/logs', 0777, true);
        $this->app->useStoragePath($this->temporaryStorage);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->temporaryStorage.'/logs/*') as $file) {
            unlink($file);
        }
        rmdir($this->temporaryStorage.'/logs');
        rmdir($this->temporaryStorage);
        $this->app->useStoragePath($this->originalStorage);
        parent::tearDown();
    }

    public function test_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/logs-sistema')->assertUnauthorized();
    }

    public function test_endpoint_rejects_non_administrator(): void
    {
        $user = new User(['estado' => 'activo', 'debe_cambiar_password' => false]);
        $user->setRelation('rol', null);
        $this->actingAs($user, 'sanctum')->getJson('/api/logs-sistema')->assertForbidden();
    }

    public function test_filters_pagination_and_context_allowlist(): void
    {
        $user = new User(['estado' => 'activo', 'es_admin_central' => true]);
        $lines = [];
        foreach ([200, 403, 500] as $status) {
            $lines[] = json_encode([
                'datetime' => '2026-10-22T12:00:00-04:00',
                'level_name' => $status === 500 ? 'ERROR' : 'INFO',
                'context' => ['ruta' => 'api/backups', 'estado' => $status, 'password' => 'secret'],
            ]);
        }
        file_put_contents(storage_path('logs/sistema-2026-10-22.log'), implode("\n", $lines)."\ninvalid-json\n");
        $request = Request::create('/api/logs-sistema', 'GET', ['fecha' => '2026-10-22', 'nivel' => 'error', 'buscar' => 'backups', 'per_page' => 1]);
        $request->setUserResolver(fn () => $user);
        $result = (new LogSistemaController)->index($request)->getData(true);
        $this->assertSame(1, $result['meta']['total']);
        $this->assertSame(500, $result['data'][0]['estado']);
        $this->assertStringNotContainsString('secret', json_encode($result));
    }

    public function test_missing_file_is_an_empty_result(): void
    {
        $request = Request::create('/api/logs-sistema', 'GET', ['fecha' => '2026-10-22']);
        $request->setUserResolver(fn () => new User(['estado' => 'activo', 'es_admin_central' => true]));
        $this->assertSame([], (new LogSistemaController)->index($request)->getData(true)['data']);
    }

    public function test_channel_writes_json_using_bolivia_date(): void
    {
        $logger = (new \App\Logging\SistemaLogger)(['path' => storage_path('logs/sistema.log')]);
        $logger->info('Operacion API', ['estado' => 201]);
        $logger->close();
        $path = storage_path('logs/sistema-'.now('America/La_Paz')->format('Y-m-d').'.log');
        $entry = json_decode(file_get_contents($path), true);
        $this->assertSame(201, $entry['context']['estado']);
        $this->assertStringEndsWith('-04:00', $entry['datetime']);
    }

    public function test_invalid_date_and_inactive_administrator_are_rejected(): void
    {
        $user = new User(['estado' => 'activo', 'es_admin_central' => true, 'debe_cambiar_password' => false]);
        $this->actingAs($user, 'sanctum')->getJson('/api/logs-sistema?fecha=../../.env')->assertUnprocessable();
        $user->estado = 'inactivo';
        $this->getJson('/api/logs-sistema')->assertForbidden();
    }

    public function test_logger_does_not_record_credentials_or_query_strings(): void
    {
        $request = Request::create('/api/login?token=private', 'POST', ['password' => 'secret']);
        $request->setUserResolver(fn () => null);
        $logger = \Mockery::mock(LoggerInterface::class);
        Log::shouldReceive('channel')->once()->with('sistema')->andReturn($logger);
        $logger->shouldReceive('log')->once()->withArgs(function ($level, $message, $context) {
            $this->assertSame('warning', $level);
            $this->assertSame(401, $context['estado']);
            $this->assertStringNotContainsString('secret', json_encode($context));
            $this->assertStringNotContainsString('private', json_encode($context));

            return true;
        });
        $middleware = new RegistrarLogSistema;
        $response = $middleware->handle($request, fn () => response()->json([], 401));
        $middleware->terminate($request, $response);
    }
}
