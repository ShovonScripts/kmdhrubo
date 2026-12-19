<?php

declare(strict_types=1);

namespace App\Services\Analytics;

class ReferrerClassifier
{
    /** @return array{host: string|null, type: string} */
    public function classify(?string $referrer, ?string $siteHost = null): array
    {
        if (! is_string($referrer) || trim($referrer) === '') {
            return ['host' => null, 'type' => 'direct'];
        }

        $host = strtolower((string) parse_url($referrer, PHP_URL_HOST));
        if ($host === '') {
            return ['host' => null, 'type' => 'direct'];
        }

        $host = preg_replace('/^www\./', '', $host) ?: $host;
        if ($siteHost && str_contains($host, strtolower($siteHost))) {
            return ['host' => $host, 'type' => 'internal'];
        }

        foreach (['google.', 'bing.com', 'duckduckgo.com', 'yahoo.com', 'baidu.com', 'yandex.'] as $search) {
            if (str_contains($host, $search)) {
                return ['host' => $host, 'type' => 'search'];
            }
        }

        foreach (['facebook.com', 't.co', 'x.com', 'twitter.com', 'linkedin.com', 'instagram.com', 'youtube.com', 'reddit.com'] as $social) {
            if (str_contains($host, $social)) {
                return ['host' => $host, 'type' => 'social'];
            }
        }

        return ['host' => $host, 'type' => 'referral'];
    }
}
