<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\MediaOrganization;
use App\Models\Publication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $filters = $request->input('filter', []);

        $query = Publication::query()
            ->published()
            ->with(['mediaOrganization.logo', 'thumbnail', 'category'])
            ->orderByDesc('published_on');

        if (is_array($filters)) {
            if (! empty($filters['outlet']) && is_string($filters['outlet'])) {
                $query->whereHas('mediaOrganization', fn ($q) => $q->where('slug', $filters['outlet']));
            }
            if (! empty($filters['category']) && is_string($filters['category'])) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category']));
            }
            if (! empty($filters['year']) && is_numeric($filters['year'])) {
                $query->whereYear('published_on', (int) $filters['year']);
            }
        }

        $paginator = $query->paginate($perPage);
        $items = $paginator->getCollection()->map(fn (Publication $pub): array => self::formatItem($pub, $request))->all();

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

    public function outlets(): JsonResponse
    {
        $outlets = MediaOrganization::query()
            ->withCount(['publications' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get()
            ->map(fn (MediaOrganization $org): array => [
                'name' => $org->name,
                'slug' => $org->slug,
                'website_url' => $org->website_url,
                'publications_count' => $org->publications_count,
            ])
            ->all();

        return response()->json(['data' => $outlets]);
    }

    /** @return array<string, mixed> */
    public static function formatItem(Publication $pub, Request $request): array
    {
        return [
            'headline' => $pub->headline,
            'slug' => $pub->slug,
            'published_on' => $pub->published_on->format('Y-m-d'),
            'description' => $pub->description,
            'original_url' => $pub->original_url,
            'is_featured' => $pub->is_featured,
            'outlet' => [
                'name' => $pub->mediaOrganization->name,
                'slug' => $pub->mediaOrganization->slug,
                'logo' => $pub->mediaOrganization->logo ? MediaResource::make($pub->mediaOrganization->logo)->resolve($request) : null,
            ],
            'category' => $pub->category ? [
                'id' => $pub->category->id,
                'name' => $pub->category->name,
                'slug' => $pub->category->slug,
            ] : null,
        ];
    }
}
