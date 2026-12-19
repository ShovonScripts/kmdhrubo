<?php

declare(strict_types=1);

namespace App\Services\Spam;

use Illuminate\Support\Facades\Http;
use Throwable;

class TurnstileVerifier
{
    public function verify(?string $token, ?string $ip = null): bool
    {
        $secret = (string) config('services.turnstile.secret_key', '');

        if ($secret === '') {
            return true;
        }

        if (! is_string($token) || trim($token) === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]);

            return (bool) $response->json('success', false);
        } catch (Throwable) {
            return false;
        }
    }
}
