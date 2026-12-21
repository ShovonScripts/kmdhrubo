<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Profile;
use App\Models\SocialLink;
use App\Services\SettingsService;
use App\Support\BannerSlots;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function __invoke(Request $request, SettingsService $settings): JsonResponse
    {
        $public = $settings->publicSiteSettings();

        $bannerKeys = BannerSlots::keys();
        $bannerMediaIds = array_map(
            fn (string $key): mixed => $settings->get('banners', BannerSlots::settingKey($key, 'image_media_id')),
            $bannerKeys,
        );

        $mediaIds = array_values(array_filter([
            $settings->get('branding', 'logo_media_id'),
            $settings->get('branding', 'favicon_media_id'),
            $settings->get('seo', 'og_image_media_id'),
            $settings->get('announcement', 'image_media_id'),
            ...$bannerMediaIds,
        ], fn (mixed $id): bool => is_numeric($id) && (int) $id > 0));

        $mediaMap = $mediaIds === []
            ? collect()
            : Media::query()->whereIn('id', array_map('intval', $mediaIds))->get()->keyBy('id');

        $resolveMedia = function (mixed $id) use ($mediaMap, $request): ?array {
            if (! is_numeric($id)) {
                return null;
            }
            $media = $mediaMap->get((int) $id);

            return $media ? MediaResource::make($media)->resolve($request) : null;
        };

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

        $menus = Menu::query()
            ->whereIn('key', ['header', 'footer', 'footer_legal'])
            ->with(['items' => fn ($q) => $q->where('is_visible', true)->whereNull('parent_id')->with(['page', 'children' => fn ($c) => $c->where('is_visible', true)->with('page')])])
            ->get()
            ->keyBy('key');

        $formatMenu = function (string $key) use ($menus): array {
            $menu = $menus->get($key);
            if (! $menu) {
                return [];
            }

            return $menu->items->map(fn (MenuItem $item): array => MenuController::formatItem($item))->values()->all();
        };

        $banners = [];
        foreach ($bannerKeys as $slotKey) {
            $trimOrNull = static function (mixed $val): ?string {
                $str = trim((string) ($val ?? ''));

                return $str !== '' ? $str : null;
            };

            $banners[$slotKey] = [
                'enabled' => (bool) $settings->get('banners', BannerSlots::settingKey($slotKey, 'enabled'), false),
                'image' => $resolveMedia($settings->get('banners', BannerSlots::settingKey($slotKey, 'image_media_id'))),
                'eyebrow' => $trimOrNull($settings->get('banners', BannerSlots::settingKey($slotKey, 'eyebrow'))),
                'title' => $trimOrNull($settings->get('banners', BannerSlots::settingKey($slotKey, 'title'))),
                'subtitle' => $trimOrNull($settings->get('banners', BannerSlots::settingKey($slotKey, 'subtitle'))),
                'cta_label' => $trimOrNull($settings->get('banners', BannerSlots::settingKey($slotKey, 'cta_label'))),
                'link_url' => $trimOrNull($settings->get('banners', BannerSlots::settingKey($slotKey, 'link_url'))),
                'alt_text' => $trimOrNull($settings->get('banners', BannerSlots::settingKey($slotKey, 'alt_text'))),
                'open_in_new_tab' => (bool) $settings->get('banners', BannerSlots::settingKey($slotKey, 'open_in_new_tab'), false),
                'overlay' => (string) $settings->get('banners', BannerSlots::settingKey($slotKey, 'overlay'), 'medium'),
            ];
        }

        return response()->json([
            'data' => [
                'name' => $public['site_name'],
                'tagline' => $public['tagline'],
                'description' => $settings->get('seo', 'default_description', ''),
                'url' => config('kmdhrubo.domains.frontend', 'https://kmdhrubo.com'),
                'timezone' => $public['timezone'],
                'locale' => $public['locale'],
                'footer_note' => $public['footer_note'],
                'logo' => $resolveMedia($settings->get('branding', 'logo_media_id')),
                'favicon' => $resolveMedia($settings->get('branding', 'favicon_media_id')),
                'default_og_image' => $resolveMedia($settings->get('seo', 'og_image_media_id')),
                'features' => $public['features'],
                'analytics' => $public['analytics'],
                'social_links' => $socialLinks,
                'menus' => [
                    'header' => $formatMenu('header'),
                    'footer' => $formatMenu('footer'),
                    'footer_legal' => $formatMenu('footer_legal'),
                ],
                'defaults' => [
                    'seo' => [
                        'title_template' => $settings->get('seo', 'title_template', '%s — KM Dhrubo'),
                        'robots_index' => (bool) $settings->get('seo', 'robots_index', true),
                        'twitter_handle' => (string) $settings->get('seo', 'twitter_handle', ''),
                    ],
                ],
                'contact' => [
                    'email_public' => $public['contact']['public_email'],
                    'location' => $public['contact']['location'],
                    'categories' => $public['contact']['categories'],
                ],
                'turnstile_site_key' => $public['turnstile_site_key'],
                'profile_configured' => Profile::query()->exists(),
                'announcement' => [
                    'enabled' => (bool) $settings->get('announcement', 'enabled', false),
                    'image' => $resolveMedia($settings->get('announcement', 'image_media_id')),
                    'link_url' => ($announcementUrl = trim((string) $settings->get('announcement', 'link_url', ''))) !== '' ? $announcementUrl : null,
                    'open_in_new_tab' => (bool) $settings->get('announcement', 'open_in_new_tab', true),
                    'alt_text' => ($announcementAlt = trim((string) $settings->get('announcement', 'alt_text', ''))) !== '' ? $announcementAlt : null,
                    'version' => (string) $settings->get('announcement', 'version', '1'),
                ],
                'banners' => $banners,
            ],
        ]);
    }
}
