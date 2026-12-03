<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

class TotpService
{
    protected Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    public function generarSecreto(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    public function generarQrUrl(User $user, string $secreto): string
    {
        return $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secreto
        );
    }

    /** QR en SVG codificado en base64, listo para <img src="data:image/svg+xml;base64,..."> */
    public function generarQrSvg(User $user, string $secreto): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd()));

        return base64_encode($writer->writeString($this->generarQrUrl($user, $secreto)));
    }

    public function verificarCodigo(string $secreto, string $codigo): bool
    {
        return (bool) $this->google2fa->verifyKey($secreto, $codigo);
    }

    public function activarTotp(User $user, string $secreto): void
    {
        $user->update([
            'totp_secret'      => $secreto,
            'totp_activo'      => true,
            'totp_activado_en' => now(),
        ]);
    }
}
