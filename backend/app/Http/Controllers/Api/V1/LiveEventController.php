<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\LiveEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveEventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $events = LiveEvent::query()
            ->published()
            ->with(['cover'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('starts_at')
            ->get()
            ->map(fn (LiveEvent $event): array => self::formatSummary($event, $request))
            ->values();

        $live = $events->where('state', 'live')->values()->all();
        $upcoming = $events->where('state', 'upcoming')->sortBy('starts_at')->values()->all();
        $ended = $events->where('state', 'ended')->sortByDesc('starts_at')->values()->all();

        return response()->json([
            'data' => [
                'live' => $live,
                'upcoming' => $upcoming,
                'ended' => $ended,
                'all' => $events->all(),
            ],
        ]);
    }

    public function show(string $slug, Request $request): JsonResponse
    {
        $event = LiveEvent::query()
            ->published()
            ->where('slug', $slug)
            ->with(['cover'])
            ->firstOrFail();

        return response()->json([
            'data' => array_merge(self::formatSummary($event, $request), [
                'description' => $event->description_json,
                'description_text' => $event->description_text,
            ]),
        ]);
    }

    /** @return array<string, mixed> */
    public static function formatSummary(LiveEvent $event, Request $request): array
    {
        return [
            'title' => $event->title,
            'slug' => $event->slug,
            'summary' => $event->summary,
            'starts_at' => $event->starts_at?->toIso8601String(),
            'ends_at' => $event->ends_at?->toIso8601String(),
            'timezone' => $event->timezone ?: 'Asia/Dhaka',
            'location' => $event->location,
            'platform' => $event->platform,
            'state' => $event->effectiveState(),
            'youtube_id' => $event->youtube_id,
            'youtube_url' => $event->youtube_url,
            'external_url' => $event->external_url,
            'cta_label' => $event->cta_label,
            'is_featured' => $event->is_featured,
            'cover' => $event->cover ? MediaResource::make($event->cover)->resolve($request) : null,
        ];
    }
}
