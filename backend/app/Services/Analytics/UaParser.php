<?php

declare(strict_types=1);

namespace App\Services\Analytics;

class UaParser
{
    /** @return array{device_type: string, browser: string, os: string} */
    public function parse(string $userAgent): array
    {
        $ua = strtolower($userAgent);

        $device = 'desktop';
        if (str_contains($ua, 'ipad') || str_contains($ua, 'tablet')) {
            $device = 'tablet';
        } elseif (str_contains($ua, 'mobile') || str_contains($ua, 'iphone') || str_contains($ua, 'android')) {
            $device = 'mobile';
        }

        $browser = 'Other';
        if (str_contains($ua, 'edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($ua, 'firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($ua, 'chrome/') && ! str_contains($ua, 'chromium')) {
            $browser = 'Chrome';
        } elseif (str_contains($ua, 'safari/') && ! str_contains($ua, 'chrome/')) {
            $browser = 'Safari';
        }

        $os = 'Other';
        if (str_contains($ua, 'windows')) {
            $os = 'Windows';
        } elseif (str_contains($ua, 'mac os') || str_contains($ua, 'macos')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'android')) {
            $os = 'Android';
        } elseif (str_contains($ua, 'iphone') || str_contains($ua, 'ipad')) {
            $os = 'iOS';
        } elseif (str_contains($ua, 'linux')) {
            $os = 'Linux';
        }

        return [
            'device_type' => $device,
            'browser' => $browser,
            'os' => $os,
        ];
    }
}
