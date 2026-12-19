<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\SocialLink;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;

class SiteController extends Controller
{
    public function __invoke(SettingsService $settings): JsonResponse
    {
        $public = $settings->publicSiteSettings();

        $socialLinks = SocialLink::query()
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (SocialLink $link): array => [
                'platform' => $link->platform,
                'label' => $link->label,
                'url' => $link->url,
                'is_academic' => $link->is_academic,
            ])
            ->all();

        $profileExists = Profile::query()->exists();

        return response()->json([
            'data' => [
                'name' => $public['site_name'],
                'tagline' => $public['tagline'],
                'description' => $settings->get('seo', 'default_description', ''),
                'url' => config('kmdhrubo.domains.frontend', 'https://kmdhrubo.com'),
                'timezone' => $public['timezone'],
                'logo' => null,
                'features' => $public['features'],
                'social_links' => $socialLinks,
                'menus' => [
                    'header' => [],
                    'footer' => [],
                    'footer_legal' => [],
                ],
                'defaults' => [
                    'seo' => [
                        'title_template' => $settings->get('seo', 'title_template', '%s — KM Dhrubo'),
                    ],
                ],
                'contact' => [
                    'email_public' => $public['contact']['public_email'],
                    'categories' => $public['contact']['categories'],
                ],
                'turnstile_site_key' => $public['turnstile_site_key'],
                'profile_configured' => $profileExists,
            ],
        ]);
    }
}
