<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Http\Resources\PostSummaryResource;
use App\Models\Page;
use App\Models\Post;
use App\Models\Profile;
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
                    Post::query()
                        ->published()
                        ->featured()
                        ->with(['featuredMedia', 'categories', 'tags'])
                        ->latest('published_at')
                        ->limit($limit)
                        ->get()
                )->resolve($request),
                'latest_posts' => PostSummaryResource::collection(
                    Post::query()
                        ->published()
                        ->with(['featuredMedia', 'categories', 'tags'])
                        ->latest('published_at')
                        ->limit($limit)
                        ->get()
                )->resolve($request),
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

            if ($section->type === 'hero' && $profile) {
                $payload['portrait'] = $profile->portrait ? MediaResource::make($profile->portrait)->resolve($request) : null;
                $payload['designations'] = $profile->designations ?? [];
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
