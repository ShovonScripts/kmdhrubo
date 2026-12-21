<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Http\Resources\PostSummaryResource;
use App\Models\Achievement;
use App\Models\Media;
use App\Models\Page;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\TalkShow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $home = Page::query()
            ->published()
            ->where('slug', 'home')
            ->with(['sections' => fn ($q) => $q->where('is_enabled', true)->orderBy('sort_order')])
            ->first();

        if (! $home) {
            return response()->json(['data' => ['sections' => []]]);
        }

        $profile = Profile::query()->with('portrait')->first();

        $sections = $home->sections->map(function ($section) use ($profile, $request): array {
            $config = is_array($section->config) ? $section->config : [];
            $limit = max(1, min(12, (int) ($config['limit'] ?? 3)));

            $items = match ($section->type) {
                'featured_posts' => PostSummaryResource::collection(
                    Post::query()->published()->featured()->with(['featuredMedia', 'categories', 'tags'])->latest('published_at')->limit($limit)->get()
                )->resolve($request),
                'latest_posts' => PostSummaryResource::collection(
                    Post::query()->published()->with(['featuredMedia', 'categories', 'tags'])->latest('published_at')->limit($limit)->get()
                )->resolve($request),
                'latest_publications' => Publication::query()->published()->with(['mediaOrganization.logo', 'category'])->orderByDesc('published_on')->limit($limit)->get()
                    ->map(fn (Publication $p): array => PublicationController::formatItem($p, $request))->all(),
                'featured_talk_shows' => TalkShow::query()->published()->where('is_featured', true)->with(['thumbnail', 'category'])->orderByDesc('show_date')->limit($limit)->get()
                    ->map(fn (TalkShow $s): array => TalkShowController::formatSummary($s, $request))->all(),
                'featured_research' => ResearchProject::query()->published()->where('is_featured', true)->with(['category', 'thumbnail'])->orderByDesc('publication_date')->limit($limit)->get()
                    ->map(fn (ResearchProject $r): array => ResearchController::formatSummary($r, $request))->all(),
                'featured_photography' => Photo::query()->published()->where('is_featured', true)->with(['media', 'album'])->orderByDesc('taken_at')->limit($limit)->get()
                    ->map(fn (Photo $p): array => PhotographyController::formatPhoto($p, $request))->all(),
                'achievements_strip' => Achievement::query()->published()->orderByDesc('achieved_on')->limit($limit)->get()
                    ->map(fn (Achievement $a): array => [
                        'title' => $a->title,
                        'slug' => $a->slug,
                        'type' => $a->type->value,
                        'issuer' => $a->issuer,
                        'achieved_on' => $a->achieved_on->format('Y-m-d'),
                    ])->all(),
                default => [],
            };

            $payload = [
                'id' => $section->id,
                'type' => $section->type,
                'eyebrow' => $section->eyebrow,
                'title' => $section->title,
                'description' => $section->description,
                'config' => $config,
                'items' => $items,
            ];

            if ($section->type === 'hero') {
                $latestPost = Post::query()
                    ->published()
                    ->with(['featuredMedia', 'categories', 'tags'])
                    ->orderByDesc('is_featured')
                    ->latest('published_at')
                    ->first();

                $heroImageId = $config['hero_image_media_id'] ?? null;
                $customHeroMedia = is_numeric($heroImageId) && (int) $heroImageId > 0
                    ? Media::query()->find((int) $heroImageId)
                    : null;
                $resolvedHeroMedia = $customHeroMedia ?? $profile?->portrait;

                $payload['portrait'] = $resolvedHeroMedia
                    ? MediaResource::make($resolvedHeroMedia)->resolve($request)
                    : null;
                $payload['hero_image'] = $customHeroMedia
                    ? MediaResource::make($customHeroMedia)->resolve($request)
                    : null;

                $rawSlides = is_array($config['slides'] ?? null) ? array_values($config['slides']) : [];
                $slideMediaIds = [];
                foreach ($rawSlides as $s) {
                    if (is_array($s) && is_numeric($s['image_media_id'] ?? null) && (int) $s['image_media_id'] > 0) {
                        $slideMediaIds[(int) $s['image_media_id']] = true;
                    }
                }
                $slideMediaMap = $slideMediaIds === []
                    ? collect()
                    : Media::query()->whereIn('id', array_keys($slideMediaIds))->get()->keyBy('id');

                $resolvedSlides = [];
                foreach ($rawSlides as $s) {
                    if (! is_array($s) || ! is_numeric($s['image_media_id'] ?? null)) {
                        continue;
                    }
                    $media = $slideMediaMap->get((int) $s['image_media_id']);
                    if (! $media) {
                        continue;
                    }
                    $trimOrNull = static fn (mixed $v): ?string => ($str = trim((string) ($v ?? ''))) !== '' ? $str : null;
                    $resolvedSlides[] = [
                        'image' => MediaResource::make($media)->resolve($request),
                        'eyebrow' => $trimOrNull($s['eyebrow'] ?? null),
                        'meta' => $trimOrNull($s['meta'] ?? null),
                        'headline' => $trimOrNull($s['headline'] ?? null),
                        'subtitle' => $trimOrNull($s['subtitle'] ?? null),
                        'text_style' => (string) ($s['text_style'] ?? 'editorial-serif'),
                        'text_align' => (string) ($s['text_align'] ?? 'left'),
                        'overlay' => (string) ($s['overlay'] ?? 'balanced'),
                        'alt_text' => $trimOrNull($s['alt_text'] ?? null),
                        'cta_label' => $trimOrNull($s['cta_label'] ?? null),
                        'cta_url' => $trimOrNull($s['cta_url'] ?? null),
                        'secondary_cta_label' => $trimOrNull($s['secondary_cta_label'] ?? null),
                        'secondary_cta_url' => $trimOrNull($s['secondary_cta_url'] ?? null),
                        'open_in_new_tab' => (bool) ($s['open_in_new_tab'] ?? false),
                    ];
                }
                $payload['hero_slides'] = $resolvedSlides;
                $payload['designations'] = $profile?->designations ?? [];
                $payload['location'] = $profile?->location;
                $payload['latest_post'] = $latestPost
                    ? PostSummaryResource::make($latestPost)->resolve($request)
                    : null;
                $payload['stats'] = [
                    'posts' => Post::query()->published()->count(),
                    'publications' => Publication::query()->published()->count(),
                    'talk_shows' => TalkShow::query()->published()->count(),
                    'research' => ResearchProject::query()->published()->count(),
                    'photos' => Photo::query()->published()->count(),
                    'achievements' => Achievement::query()->published()->count(),
                ];
            }

            return $payload;
        })->values()->all();

        return response()->json([
            'data' => [
                'sections' => $sections,
            ],
        ]);
    }
}
