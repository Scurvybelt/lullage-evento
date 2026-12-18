<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/** Campo trampa + tiempo mínimo de llenado + Cloudflare Turnstile opcional. */
class AntiSpam
{
    public static function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    /** @return string|null mensaje de error, o null si todo bien */
    public static function check(Request $request): ?string
    {
        $generic = 'No pudimos validar tu envío. Recarga la página e inténtalo de nuevo.';
        if (filled($request->input('website'))) {
            return $generic;
        }
        try {
            $issued = (int) Crypt::decryptString((string) $request->input('form_token'));
        } catch (\Throwable) {
            return $generic;
        }
        $elapsed = time() - $issued;
        if ($elapsed < (int) config('tickets.min_form_seconds')) {
            return 'Enviaste el formulario demasiado rápido. Inténtalo de nuevo.';
        }
        if ($elapsed > 6 * 3600) {
            return 'El formulario expiró. Recarga la página e inténtalo de nuevo.';
        }

        if ($secret = config('tickets.turnstile_secret')) {
            try {
                $ok = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => (string) $request->input('cf-turnstile-response'),
                    'remoteip' => $request->ip(),
                ])->json('success');
            } catch (\Throwable) {
                $ok = false;
            }
            if (! $ok) {
                return 'No pudimos verificar que eres una persona. Inténtalo de nuevo.';
            }
        }

        return null;
    }
}
