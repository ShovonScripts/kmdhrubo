<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SettingsService
{
    public const CACHE_KEY = 'settings:all';

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        /** @var array<string, array<string, mixed>> */
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $grouped = [];

            foreach (Setting::query()->get() as $setting) {
                $value = $setting->value;
                if ($setting->is_encrypted && is_string($value)) {
                    $value = Crypt::decryptString($value);
                }
                $grouped[$setting->group][$setting->key] = $value;
            }

            return $grouped;
        });
    }

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$group][$key] ?? $default;
    }

    public function set(string $group, string $key, mixed $value, bool $encrypt = false): void
    {
        $storedValue = $encrypt && is_string($value) && $value !== ''
            ? Crypt::encryptString($value)
            : $value;

        Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $storedValue, 'is_encrypted' => $encrypt],
        );

        $this->forgetCache();
    }

    /** @return array<string, mixed> */
    public function publicSiteSettings(): array
    {
        return [
            'site_name' => $this->get('general', 'site_name', config('app.name', 'KM Dhrubo')),
            'tagline' => $this->get('general', 'tagline', 'Journalist, Researcher & Author'),
            'timezone' => $this->get('general', 'timezone', 'Asia/Dhaka'),
            'locale' => $this->get('general', 'locale', 'en'),
            'footer_note' => $this->get('general', 'footer_note', ''),
            'features' => [
                'newsletter' => (bool) $this->get('features', 'newsletter', config('kmdhrubo.features.newsletter')),
                'comments' => (bool) $this->get('features', 'comments', config('kmdhrubo.features.comments')),
                'search' => (bool) $this->get('features', 'search', true),
                'analytics' => (bool) $this->get('analytics', 'enabled', config('kmdhrubo.features.analytics')),
            ],
            'analytics' => [
                'respect_dnt' => (bool) $this->get('analytics', 'respect_dnt', true),
            ],
            'contact' => [
                'public_email' => $this->get('contact', 'public_email'),
                'location' => $this->get('contact', 'location', ''),
                'categories' => $this->get('contact', 'categories', ['General', 'Editorial', 'Speaking', 'Research']),
            ],
            'turnstile_site_key' => config('services.turnstile.site_key'),
        ];
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
