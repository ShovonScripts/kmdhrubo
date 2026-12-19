<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Album;
use App\Models\Photo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhotographyController extends Controller
{
    public function albums(Request $request): JsonResponse
    {
        $albums = Album::query()
            ->published()
            ->with(['coverMedia', 'category'])
            ->withCount(['photos' => fn ($q) => $q->published()])
            ->orderByDesc('event_date')
            ->get()
            ->map(fn (Album $album): array => [
                'title' => $album->title,
                'slug' => $album->slug,
                'description' => $album->description,
                'event_date' => $album->event_date?->format('Y-m-d'),
                'location_name' => $album->location_name,
                'photos_count' => $album->photos_count,
                'cover' => $album->coverMedia ? MediaResource::make($album->coverMedia)->resolve($request) : null,
            ])
            ->all();

        return response()->json(['data' => $albums]);
    }

    public function showAlbum(string $slug, Request $request): JsonResponse
    {
        $album = Album::query()
            ->published()
            ->where('slug', $slug)
            ->with(['coverMedia', 'photos' => fn ($q) => $q->published()->with(['media', 'album'])->orderBy('sort_order')])
            ->firstOrFail();

        return response()->json([
            'data' => [
                'title' => $album->title,
                'slug' => $album->slug,
                'description' => $album->description,
                'event_date' => $album->event_date?->format('Y-m-d'),
                'location_name' => $album->location_name,
                'photos' => $album->photos->map(fn (Photo $p): array => self::formatPhoto($p, $request))->all(),
            ],
        ]);
    }

    public function photos(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 24)));

        $paginator = Photo::query()
            ->published()
            ->with(['media', 'album', 'category'])
            ->orderByDesc('taken_at')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(fn (Photo $p): array => self::formatPhoto($p, $request))->all();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    public function showPhoto(string $slug, Request $request): JsonResponse
    {
        $photo = Photo::query()
            ->published()
            ->where('slug', $slug)
            ->with(['media', 'album', 'category'])
            ->firstOrFail();

        return response()->json(['data' => self::formatPhoto($photo, $request)]);
    }

    /** @return array<string, mixed> */
    public static function formatPhoto(Photo $photo, Request $request): array
    {
        return [
            'title' => $photo->title,
            'slug' => $photo->slug,
            'caption' => $photo->caption,
            'description' => $photo->description,
            'alt_text' => $photo->alt_text,
            'location_name' => $photo->location_name,
            'latitude' => $photo->show_exact_location ? $photo->latitude : null,
            'longitude' => $photo->show_exact_location ? $photo->longitude : null,
            'taken_at' => $photo->taken_at?->toIso8601ZuluString(),
            'exif' => $photo->exif ?? [],
            'credit' => $photo->credit,
            'media' => MediaResource::make($photo->media)->resolve($request),
            'album' => $photo->album ? [
                'title' => $photo->album->title,
                'slug' => $photo->album->slug,
            ] : null,
        ];
    }
}
