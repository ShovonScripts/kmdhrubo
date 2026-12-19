<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(SettingsService $settings): void
    {
        $defaults = [
            'general' => [
                'site_name' => 'KM Dhrubo',
                'tagline' => 'Journalist, Researcher, Author, Talk-Show Host & Photographer',
                'timezone' => 'Asia/Dhaka',
            ],
            'seo' => [
                'title_template' => '%s — KM Dhrubo',
                'default_description' => 'Official digital publishing platform of KM Dhrubo.',
                'robots_ai_policy' => 'allow',
            ],
            'contact' => [
                'public_email' => (string) env('ADMIN_EMAIL', 'contact@kmdhrubo.com'),
                'categories' => ['General Inquiry', 'Editorial / Pitch', 'Speaking / Media', 'Academic / Research'],
                'auto_reply_enabled' => true,
            ],
            'features' => [
                'newsletter' => (bool) env('FEATURE_NEWSLETTER', true),
                'comments' => (bool) env('FEATURE_COMMENTS', false),
                'search' => true,
            ],
            'analytics' => [
                'enabled' => (bool) env('ANALYTICS_ENABLED', true),
                'retention_days' => 180,
                'store_city' => false,
                'cookie_mode' => (bool) env('ANALYTICS_COOKIE_MODE', false),
                'respect_dnt' => (bool) env('ANALYTICS_RESPECT_DNT', true),
            ],
            'editor' => [
                'autosave_interval_seconds' => 10,
                'reading_speed_wpm' => 220,
            ],
        ];

        foreach ($defaults as $group => $items) {
            foreach ($items as $key => $value) {
                if ($settings->get($group, $key) === null) {
                    $settings->set($group, $key, $value);
                }
            }
        }
    }
}
