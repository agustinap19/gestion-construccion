<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Reconfiguración del autenticador por un usuario ya autenticado (por ejemplo, al cambiar de celular).
 * La API usa tokens sin sesión, así que el secreto pendiente se guarda en caché por usuario.
 */
class TotpController extends Controller
{
    public function __construct(protected TotpService $totpService) {}

    public function setup(Request $request)
    {
        $user    = $request->user();
        $secreto = $this->totpService->generarSecreto();

        Cache::put($this->clave($user->id), $secreto, now()->addMinutes(10));

        return response()->json([
            'secreto' => $secreto,
            'qr_svg'  => $this->totpService->generarQrSvg($user, $secreto),
            'mensaje' => 'Escanea el QR con tu app autenticadora y confirma con un código',
        ]);
    }

    public function confirmar(Request $request)
    {
        $request->validate(['codigo' => 'required|digits:6']);

        $user    = $request->user();
        $secreto = Cache::get($this->clave($user->id));

        if (!$secreto) {
            return response()->json(['error' => 'No hay configuración pendiente o expiró. Genera un nuevo QR.'], 400);
        }

        if (!$this->totpService->verificarCodigo($secreto, $request->codigo)) {
            return response()->json(['error' => 'Código incorrecto'], 422);
        }

        $this->totpService->activarTotp($user, $secreto);
        Cache::forget($this->clave($user->id));

        return response()->json(['mensaje' => 'Autenticador actualizado correctamente']);
    }

    public function estado(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'totp_activo'      => $user->totp_activo,
            'totp_activado_en' => $user->totp_activado_en,
        ]);
    }

    private function clave(int $userId): string
    {
        return 'totp_reconfigurar:' . $userId;
    }
}
