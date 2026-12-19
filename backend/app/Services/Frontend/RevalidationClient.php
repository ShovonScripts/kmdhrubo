<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class RevalidationClient
{
    /** @param list<string> $tags */
    public function revalidate(array $tags): void
    {
        $url = (string) config('services.revalidate.url', env('REVALIDATE_URL', ''));
        $secret = (string) config('services.revalidate.secret', env('REVALIDATE_SECRET', ''));

        if ($url === '' || $secret === '' || $tags === []) {
            return;
        }

        $payload = json_encode(['tags' => array_values(array_unique($tags))]);
        if (! is_string($payload)) {
            return;
        }

        $signature = hash_hmac('sha256', $payload, $secret);

        try {
            Http::timeout(5)
                ->withHeaders([
                    'X-Revalidate-Signature' => $signature,
                    'Content-Type' => 'application/json',
                ])
                ->withBody($payload, 'application/json')
                ->post($url);
        } catch (Throwable $e) {
            Log::warning('Frontend revalidation failed', [
                'tags' => $tags,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
