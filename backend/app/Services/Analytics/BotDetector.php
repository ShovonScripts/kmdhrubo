<?php

declare(strict_types=1);

namespace App\Services\Analytics;

class BotDetector
{
    /** @var list<string> */
    private const PATTERNS = [
        'bot',
        'crawl',
        'spider',
        'slurp',
        'bingpreview',
        'facebookexternalhit',
        'twitterbot',
        'whatsapp',
        'telegrambot',
        'linkedinbot',
        'headlesschrome',
        'phantomjs',
        'lighthouse',
        'pagespeed',
        'gtmetrix',
        'pingdom',
        'uptime',
        'curl/',
        'wget/',
        'python-requests',
        'go-http-client',
        'okhttp',
    ];

    public function isBot(?string $userAgent): bool
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return true;
        }

        $lower = strtolower($userAgent);
        foreach (self::PATTERNS as $pattern) {
            if (str_contains($lower, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
