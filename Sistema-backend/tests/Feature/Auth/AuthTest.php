<?php

namespace Tests\Feature\Auth;

use App\Models\CodigoOtp;
use App\Models\DispositivoConfiable;
use App\Models\Rol;
use App\Models\TokenRecuperacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function crearRol(): Rol
    {
        return Rol::create([
            'nombre'         => 'tecnico_campo',
            'nombre_visible' => 'Tecnico de Campo',
            'descripcion'    => 'Test',
            'es_sistema'     => true,
            'estado'         => 'activo',
        ]);
    }

    private const SECRETO = 'JBSWY3DPEHPK3PXP';

    private function codigoActual(string $secreto = self::SECRETO): string
    {
        return (new Google2FA())->getCurrentOtp($secreto);
    }

    /** Por defecto el usuario ya tiene su autenticador configurado. */
    private function crearUsuario(array $attrs = []): User
    {
        $rol = $this->crearRol();
        $user = User::create(array_merge([
            'nombre'                => 'Test',
            'apellido_paterno'      => 'Usuario',
            'email'                 => 'test@cakanagf.com',
            'password'              => Hash::make('Password123!'),
            'rol_id'                => $rol->id,
            'estado'                => 'activo',
            'debe_cambiar_password' => false,
            'intentos_fallidos'     => 0,
        ], $attrs));

        // totp_* no es asignable en masa: se fija aparte
        $user->forceFill([
            'totp_secret'      => array_key_exists('totp_secret', $attrs) ? $attrs['totp_secret'] : self::SECRETO,
            'totp_activo'      => $attrs['totp_activo'] ?? true,
            'totp_activado_en' => now(),
        ])->save();

        return $user;
    }

    private function registrarDispositivo(User $user, string $fingerprint): void
    {
        DispositivoConfiable::create([
            'usuario_id'         => $user->id,
            'fingerprint'        => $fingerprint,
            'nombre_dispositivo' => 'Chrome en Windows 10/11',
            'ip_registro'        => '127.0.0.1',
            'ultimo_uso'         => now(),
            'activo'             => true,
        ]);
    }

    private function loginPayload(array $extra = []): array
    {
        return array_merge([
            'email'       => 'test@cakanagf.com',
            'password'    => 'Password123!',
            'fingerprint' => 'fp-device-new',
        ], $extra);
    }

    public function test_login_correcto_dispositivo_confiable(): void
    {
        Mail::fake();
        $user = $this->crearUsuario();
        $this->registrarDispositivo($user, 'fp-confiable');

        $response = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-confiable']));

        $response->assertOk()
            ->assertJsonPath('data.tipo_respuesta', 'login_exitoso')
            ->assertJsonStructure(['data' => ['token', 'usuario', 'permisos']]);
    }

    public function test_login_dispositivo_nuevo_requiere_otp(): void
    {
        Mail::fake();
        $this->crearUsuario();

        $response = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-nuevo-unico']));

        $response->assertOk()
            ->assertJsonPath('data.tipo_respuesta', 'requiere_2fa')
            ->assertJsonStructure(['data' => ['token_temporal']]);

        $this->assertArrayNotHasKey('token', $response->json('data') ?? []);
    }

    public function test_verificar_otp_correcto_emite_token(): void
    {
        Mail::fake();
        $user = $this->crearUsuario();

        $loginResp = $this->postJson('/api/login', $this->loginPayload());
        $loginResp->assertOk();
        $tokenTemporal = $loginResp->json('data.token_temporal');

        $this->assertNotNull(CodigoOtp::where('usuario_id', $user->id)->latest()->first());

        $response = $this->postJson('/api/2fa/verificar-otp', [
            'token_temporal'      => $tokenTemporal,
            'codigo'              => $this->codigoActual(),
            'confiar_dispositivo' => false,
            'fingerprint'         => 'fp-device-new',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.tipo_respuesta', 'login_exitoso')
            ->assertJsonStructure(['data' => ['token', 'usuario']]);
    }

    public function test_confiar_dispositivo_segundo_login_sin_otp(): void
    {
        Mail::fake();
        $user = $this->crearUsuario();

        $loginResp = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-confiar']));
        $loginResp->assertOk();
        $tokenTemporal = $loginResp->json('data.token_temporal');

        $this->postJson('/api/2fa/verificar-otp', [
            'token_temporal'      => $tokenTemporal,
            'codigo'              => $this->codigoActual(),
            'confiar_dispositivo' => true,
            'fingerprint'         => 'fp-confiar',
        ])->assertOk();

        $segundoLogin = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-confiar']));
        $segundoLogin->assertOk()
            ->assertJsonPath('data.tipo_respuesta', 'login_exitoso');
    }

    public function test_no_confiar_dispositivo_segundo_login_pide_otp(): void
    {
        Mail::fake();
        $user = $this->crearUsuario();

        $loginResp = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-no-confiar']));
        $tokenTemporal = $loginResp->json('data.token_temporal');

        $this->postJson('/api/2fa/verificar-otp', [
            'token_temporal'      => $tokenTemporal,
            'codigo'              => $this->codigoActual(),
            'confiar_dispositivo' => false,
            'fingerprint'         => 'fp-no-confiar',
        ])->assertOk();

        $segundoLogin = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-no-confiar']));
        $segundoLogin->assertOk()
            ->assertJsonPath('data.tipo_respuesta', 'requiere_2fa');
    }

    public function test_codigo_incorrecto_no_emite_token(): void
    {
        $this->crearUsuario();
        $tokenTemporal = $this->postJson('/api/login', $this->loginPayload())->json('data.token_temporal');

        $codigoMalo = $this->codigoActual() === '000000' ? '111111' : '000000';
        $this->postJson('/api/2fa/verificar-otp', [
            'token_temporal' => $tokenTemporal,
            'codigo'         => $codigoMalo,
        ])->assertStatus(400)->assertJsonPath('data', null);
    }

    public function test_ya_no_existe_la_ruta_para_entrar_sin_codigo(): void
    {
        $this->crearUsuario();
        $tokenTemporal = $this->postJson('/api/login', $this->loginPayload())->json('data.token_temporal');

        $this->postJson('/api/2fa/continuar-sin-codigo', ['token_temporal' => $tokenTemporal])
            ->assertNotFound();
    }

    public function test_usuario_sin_autenticador_debe_configurarlo(): void
    {
        $this->crearUsuario(['totp_secret' => null, 'totp_activo' => false]);

        $resp = $this->postJson('/api/login', $this->loginPayload());

        $resp->assertOk()->assertJsonPath('data.tipo_respuesta', 'requiere_configurar_2fa');
        $this->assertArrayNotHasKey('token', $resp->json('data'));
    }

    public function test_dispositivo_confiable_no_evita_configurar_autenticador(): void
    {
        $user = $this->crearUsuario(['totp_secret' => null, 'totp_activo' => false]);
        $this->registrarDispositivo($user, 'fp-viejo');

        $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-viejo']))
            ->assertJsonPath('data.tipo_respuesta', 'requiere_configurar_2fa');
    }

    public function test_configurar_autenticador_y_entrar(): void
    {
        $user = $this->crearUsuario(['totp_secret' => null, 'totp_activo' => false]);
        $tokenTemporal = $this->postJson('/api/login', $this->loginPayload())->json('data.token_temporal');

        $config = $this->postJson('/api/2fa/configurar', ['token_temporal' => $tokenTemporal]);
        $config->assertOk()->assertJsonStructure(['data' => ['secreto', 'qr_svg']]);
        $secreto = $config->json('data.secreto');

        $resp = $this->postJson('/api/2fa/confirmar-configuracion', [
            'token_temporal'      => $tokenTemporal,
            'codigo'              => $this->codigoActual($secreto),
            'confiar_dispositivo' => true,
            'fingerprint'         => 'fp-device-new',
        ]);

        $resp->assertOk()
            ->assertJsonPath('data.tipo_respuesta', 'login_exitoso')
            ->assertJsonStructure(['data' => ['token', 'usuario', 'permisos']]);

        $user->refresh();
        $this->assertTrue((bool) $user->totp_activo);
        $this->assertSame($secreto, $user->totp_secret);

        // El token temporal ya no sirve para otro intento
        $this->postJson('/api/2fa/confirmar-configuracion', [
            'token_temporal' => $tokenTemporal,
            'codigo'         => $this->codigoActual($secreto),
        ])->assertStatus(400);
    }

    public function test_configurar_con_codigo_incorrecto_no_activa(): void
    {
        $user = $this->crearUsuario(['totp_secret' => null, 'totp_activo' => false]);
        $tokenTemporal = $this->postJson('/api/login', $this->loginPayload())->json('data.token_temporal');
        $secreto = $this->postJson('/api/2fa/configurar', ['token_temporal' => $tokenTemporal])->json('data.secreto');

        $codigoMalo = $this->codigoActual($secreto) === '000000' ? '111111' : '000000';
        $this->postJson('/api/2fa/confirmar-configuracion', [
            'token_temporal' => $tokenTemporal,
            'codigo'         => $codigoMalo,
        ])->assertStatus(400);

        $this->assertFalse((bool) $user->fresh()->totp_activo);
    }

    public function test_usuario_con_autenticador_no_puede_reconfigurarlo_desde_el_login(): void
    {
        $this->crearUsuario();
        $tokenTemporal = $this->postJson('/api/login', $this->loginPayload())->json('data.token_temporal');

        $this->postJson('/api/2fa/configurar', ['token_temporal' => $tokenTemporal])->assertStatus(400);
    }

    public function test_tres_intentos_fallidos_suspende_cuenta(): void
    {
        Mail::fake();
        $user = $this->crearUsuario();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/login', $this->loginPayload(['password' => 'WrongPassword!']));
        }

        $user->refresh();
        $this->assertEquals('suspendido', $user->estado);
    }

    public function test_cuenta_suspendida_con_password_correcto_sigue_bloqueada_con_mensaje_soporte(): void
    {
        Mail::fake();
        $user = $this->crearUsuario(['estado' => 'suspendido']);

        $response = $this->postJson('/api/login', $this->loginPayload());

        $response->assertStatus(401)
            ->assertJsonFragment(['status' => 'error']);

        $message = strtolower($response->json('message'));
        $this->assertStringContainsString('bloqueada', $message);
        $this->assertStringContainsString('soporte', $message);
    }

    public function test_anti_enumeracion_mismo_mensaje(): void
    {
        Mail::fake();
        $this->crearUsuario();

        $respExistente = $this->postJson('/api/login', $this->loginPayload(['password' => 'WrongPassword!']));
        $respInexistente = $this->postJson('/api/login', [
            'email'       => 'noexiste@cakanagf.com',
            'password'    => 'WrongPassword!',
            'fingerprint' => 'fp-device-new',
        ]);

        $respExistente->assertStatus(401);
        $respInexistente->assertStatus(401);
        $this->assertEquals($respExistente->json('message'), $respInexistente->json('message'));
    }

    public function test_debe_cambiar_password_rutas_protegidas_devuelven_423(): void
    {
        Mail::fake();
        $user = $this->crearUsuario(['debe_cambiar_password' => true]);
        $this->registrarDispositivo($user, 'fp-primer-login');

        $loginResp = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-primer-login']));
        $loginResp->assertOk();
        $token = $loginResp->json('data.token');
        $this->assertNotNull($token);

        $response = $this->withToken($token)->getJson('/api/roles');
        $response->assertStatus(423)
            ->assertJsonFragment(['code' => 'PASSWORD_CHANGE_REQUIRED']);
    }

    public function test_cambio_password_libera_acceso_y_revoca_tokens_viejos(): void
    {
        Mail::fake();
        $user = $this->crearUsuario(['debe_cambiar_password' => true]);
        $this->registrarDispositivo($user, 'fp-cambio-pass');

        $loginResp = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-cambio-pass']));
        $tokenViejo = $loginResp->json('data.token');
        $this->assertNotNull($tokenViejo);

        $cambioResp = $this->withToken($tokenViejo)->postJson('/api/primer-login/cambiar-password', [
            'password_actual'             => 'Password123!',
            'nueva_password'              => 'NuevaPassword456!',
            'nueva_password_confirmation' => 'NuevaPassword456!',
        ]);
        $cambioResp->assertOk();
        $nuevoToken = $cambioResp->json('data.token');
        $this->assertNotNull($nuevoToken);

        // El token viejo NO debe ser igual al nuevo
        $this->assertNotEquals($tokenViejo, $nuevoToken);

        // Verificar en BD que el token viejo fue revocado
        $tokenHash = hash('sha256', explode('|', $tokenViejo)[1] ?? $tokenViejo);
        $tokenEnBd = \Laravel\Sanctum\PersonalAccessToken::where('token', $tokenHash)->first();
        $this->assertNull($tokenEnBd, 'El token viejo debe haber sido eliminado de la BD');

        // Nuevo token funciona en /api/me
        $this->withToken($nuevoToken)->getJson('/api/me')->assertOk();

        // Nuevo token tiene acceso a rutas normales
        $this->withToken($nuevoToken)->getJson('/api/roles')->assertOk();
    }

    public function test_recuperacion_respuesta_neutra(): void
    {
        Mail::fake();

        $resp = $this->postJson('/api/recuperacion/solicitar', ['email' => 'noexiste@cakanagf.com']);
        $resp->assertOk()->assertJsonFragment(['status' => 'success']);
    }

    public function test_recuperacion_token_valido_restablece_y_revoca_sesiones(): void
    {
        Mail::fake();
        $user = $this->crearUsuario();
        $this->registrarDispositivo($user, 'fp-recuperacion');

        $tokenStr = Str::random(60);
        TokenRecuperacion::create([
            'usuario_id' => $user->id,
            'token'      => $tokenStr,
            'expira_en'  => now()->addHour(),
            'usado'      => false,
        ]);

        $loginResp = $this->postJson('/api/login', $this->loginPayload(['fingerprint' => 'fp-recuperacion']));
        $tokenSesion = $loginResp->json('data.token');
        $this->assertNotNull($tokenSesion);

        $validarResp = $this->getJson("/api/recuperacion/validar-token/{$tokenStr}");
        $validarResp->assertOk();

        $restablecerResp = $this->postJson('/api/recuperacion/restablecer', [
            'token'                       => $tokenStr,
            'nueva_password'              => 'NuevaPass789!',
            'nueva_password_confirmation' => 'NuevaPass789!',
        ]);
        $restablecerResp->assertOk();

        $this->withToken($tokenSesion)->getJson('/api/me')->assertStatus(401);
    }

    public function test_recuperacion_token_expirado_falla(): void
    {
        Mail::fake();
        $user = $this->crearUsuario();
        $tokenStr = Str::random(60);

        TokenRecuperacion::create([
            'usuario_id' => $user->id,
            'token'      => $tokenStr,
            'expira_en'  => now()->subMinute(),
            'usado'      => false,
        ]);

        $validarResp = $this->getJson("/api/recuperacion/validar-token/{$tokenStr}");
        $validarResp->assertStatus(400);
    }

    public function test_rate_limiting_ip(): void
    {
        Mail::fake();

        // Registrar 10 intentos fallidos en intentos_acceso para la misma IP
        // para triggear el rate limit de AuditoriaAccesoService (>= 10 intentos)
        for ($i = 0; $i < 10; $i++) {
            \App\Models\IntentoAcceso::create([
                'email'      => "fake{$i}@cakanagf.com",
                'ip_address' => '127.0.0.1',
                'user_agent' => 'phpunit',
                'exitoso'    => false,
                'motivo'     => 'password_incorrecto',
                'created_at' => now(),
            ]);
        }

        // El siguiente intento debe ser bloqueado por nuestro rate limit de negocio
        $response = $this->postJson('/api/login', [
            'email'       => 'alguien@cakanagf.com',
            'password'    => 'WrongPassword!',
            'fingerprint' => 'fp-rate-limit',
        ]);

        // Puede ser 401 (rate limit de negocio) o 429 (throttle de Laravel)
        $this->assertContains($response->status(), [401, 422, 429]);

        if ($response->status() === 401) {
            $message = strtolower($response->json('message') ?? '');
            $this->assertStringContainsString('intentos', $message);
        }
    }
}
