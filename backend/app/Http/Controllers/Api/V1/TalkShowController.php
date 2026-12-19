<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\TalkShowMode;
use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\TalkShow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TalkShowController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 12)));
        $filters = $request->input('filter', []);

        $query = TalkShow::query()
            ->published()
            ->with(['thumbnail', 'category'])
            ->orderByDesc('show_date');

        if (is_array($filters)) {
            if (! empty($filters['mode']) && is_string($filters['mode'])) {
                $query->where('mode', $filters['mode']);
            }
            if (! empty($filters['category']) && is_string($filters['category'])) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category']));
            }
        }

        $paginator = $query->paginate($perPage);

        $items = $paginator->getCollection()->map(fn (TalkShow $show): array => self::formatSummary($show, $request))->all();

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

    public function show(string $slug, Request $request): JsonResponse
    {
        $show = TalkShow::query()
            ->published()
            ->where('slug', $slug)
            ->where('mode', TalkShowMode::Embed->value)
            ->with(['thumbnail', 'category', 'seoMeta'])
            ->firstOrFail();

        return response()->json([
            'data' => array_merge(self::formatSummary($show, $request), [
                'description' => $show->description_json,
                'description_text' => $show->description_text,
                'guests' => $show->guests ?? [],
                'hosts' => $show->hosts ?? [],
            ]),
        ]);
    }

    /** @return array<string, mixed> */
    public static function formatSummary(TalkShow $show, Request $request): array
    {
        return [
            'headline' => $show->headline,
            'subheadline' => $show->subheadline,
            'slug' => $show->slug,
            'mode' => $show->mode->value,
            'youtube_id' => $show->mode === TalkShowMode::Embed ? $show->youtube_id : null,
            'external_url' => $show->mode === TalkShowMode::External ? $show->external_url : null,
            'external_source_name' => $show->external_source_name,
            'program_name' => $show->program_name,
            'show_date' => $show->show_date->format('Y-m-d'),
            'is_featured' => $show->is_featured,
            'thumbnail' => $show->thumbnail ? MediaResource::make($show->thumbnail)->resolve($request) : null,
            'category' => $show->category ? [
                'id' => $show->category->id,
                'name' => $show->category->name,
                'slug' => $show->category->slug,
            ] : null,
        ];
    }
}
