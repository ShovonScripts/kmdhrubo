<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\LifeEvent;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LifeEventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->input('filter', []);

        $query = LifeEvent::query()
            ->published()
            ->where('show_on_timeline', true)
            ->with('coverMedia')
            ->orderByDesc('event_date')
            ->orderBy('sort_order');

        if (is_array($filters)) {
            if (! empty($filters['type']) && is_string($filters['type'])) {
                $query->where('event_type', $filters['type']);
            }
            if (! empty($filters['year']) && is_numeric($filters['year'])) {
                $query->whereYear('event_date', (int) $filters['year']);
            }
        }

        $events = $query->get();

        // Batch-load all gallery media IDs to prevent N+1 queries.
        $galleryIds = [];
        foreach ($events as $event) {
            foreach ($this->extractGalleryIds($event) as $id) {
                $galleryIds[$id] = true;
            }
        }
        $galleryMap = $galleryIds === []
            ? collect()
            : Media::query()->whereIn('id', array_keys($galleryIds))->get()->keyBy('id');

        $items = $events->map(fn (LifeEvent $event): array => $this->formatEvent($event, $galleryMap, $request))->all();

        return response()->json(['data' => $items]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $event = LifeEvent::query()
            ->published()
            ->where('slug', $slug)
            ->with('coverMedia')
            ->firstOrFail();

        $galleryIds = $this->extractGalleryIds($event);
        $galleryMap = $galleryIds === []
            ? collect()
            : Media::query()->whereIn('id', $galleryIds)->get()->keyBy('id');

        return response()->json([
            'data' => $this->formatEvent($event, $galleryMap, $request),
        ]);
    }

    /**
     * @return list<int>
     */
    private function extractGalleryIds(LifeEvent $event): array
    {
        $raw = is_array($event->gallery_media_ids) ? $event->gallery_media_ids : [];
        $ids = [];
        foreach ($raw as $entry) {
            $id = is_array($entry) ? ($entry['media_id'] ?? null) : $entry;
            if (is_numeric($id) && (int) $id > 0) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  Collection<int, Media>  $galleryMap
     * @return array<string, mixed>
     */
    private function formatEvent(LifeEvent $event, Collection $galleryMap, Request $request): array
    {
        $gallery = [];
        foreach ($this->extractGalleryIds($event) as $id) {
            $media = $galleryMap->get($id);
            if ($media) {
                $gallery[] = MediaResource::make($media)->resolve($request);
            }
        }

        return [
            'title' => $event->title,
            'slug' => $event->slug,
            'event_type' => $event->event_type,
            'event_type_label' => LifeEvent::EVENT_TYPES[$event->event_type] ?? ucfirst($event->event_type),
            'event_date' => $event->event_date->format('Y-m-d'),
            'end_date' => $event->end_date?->format('Y-m-d'),
            'location' => $event->location,
            'summary' => $event->summary,
            'description' => $event->description,
            'cover_media' => $event->coverMedia
                ? MediaResource::make($event->coverMedia)->resolve($request)
                : null,
            'gallery' => $gallery,
            'youtube_url' => $event->youtube_url,
            'youtube_id' => $event->youtube_id,
            'external_url' => $event->external_url,
            'is_featured' => $event->is_featured,
        ];
    }
}
