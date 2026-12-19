<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\ResearchFile;
use App\Models\ResearchProject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ResearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 12)));
        $filters = $request->input('filter', []);

        $query = ResearchProject::query()
            ->published()
            ->with(['category', 'thumbnail'])
            ->orderByDesc('publication_date');

        if (is_array($filters)) {
            if (! empty($filters['type']) && is_string($filters['type'])) {
                $query->where('type', $filters['type']);
            }
            if (! empty($filters['status']) && is_string($filters['status'])) {
                $query->where('research_status', $filters['status']);
            }
        }

        $paginator = $query->paginate($perPage);
        $items = $paginator->getCollection()->map(fn (ResearchProject $item): array => self::formatSummary($item, $request))->all();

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
        $project = ResearchProject::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category', 'thumbnail', 'files.media'])
            ->firstOrFail();

        $files = $project->files
            ->where('is_public', true)
            ->values()
            ->map(fn (ResearchFile $file): array => [
                'id' => $file->media->ulid,
                'label' => $file->label,
                'file_kind' => $file->file_kind->value,
                'size_bytes' => $file->media->size_bytes,
                'download_count' => $file->download_count,
                'download_url' => route('api.v1.research.download', ['slug' => $project->slug, 'ulid' => $file->media->ulid]),
            ])
            ->all();

        return response()->json([
            'data' => array_merge(self::formatSummary($project, $request), [
                'abstract' => $project->abstract_json,
                'abstract_text' => $project->abstract_text,
                'authors' => $project->authors ?? [],
                'doi' => $project->doi,
                'doi_url' => $project->doi ? "https://doi.org/{$project->doi}" : null,
                'citation_text' => $project->citation_text,
                'citation_bibtex' => $project->citation_bibtex,
                'external_url' => $project->external_url,
                'keywords' => $project->keywords ?? [],
                'files' => $files,
            ]),
        ]);
    }

    public function download(string $slug, string $ulid): RedirectResponse
    {
        $project = ResearchProject::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $file = ResearchFile::query()
            ->where('research_project_id', $project->id)
            ->where('is_public', true)
            ->whereHas('media', fn ($q) => $q->where('ulid', $ulid))
            ->with('media')
            ->firstOrFail();

        $file->increment('download_count');

        return redirect()->away($file->media->url());
    }

    /** @return array<string, mixed> */
    public static function formatSummary(ResearchProject $project, Request $request): array
    {
        return [
            'title' => $project->title,
            'slug' => $project->slug,
            'type' => $project->type->value,
            'research_status' => $project->research_status->value,
            'venue' => $project->venue,
            'publication_date' => $project->publication_date?->format('Y-m-d'),
            'doi' => $project->doi,
            'is_featured' => $project->is_featured,
            'thumbnail' => $project->thumbnail ? MediaResource::make($project->thumbnail)->resolve($request) : null,
            'category' => $project->category ? [
                'id' => $project->category->id,
                'name' => $project->category->name,
                'slug' => $project->category->slug,
            ] : null,
        ];
    }
}
