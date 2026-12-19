<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostDetailResource;
use App\Http\Resources\PostSummaryResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 12)));
        $filters = $request->input('filter', []);
        $sort = $request->string('sort', '-published_at')->toString();

        $query = Post::query()
            ->published()
            ->with(['featuredMedia', 'categories', 'tags']);

        if (is_array($filters)) {
            if (! empty($filters['category']) && is_string($filters['category'])) {
                $slugs = array_filter(explode(',', $filters['category']));
                $query->whereHas('categories', fn ($q) => $q->whereIn('slug', $slugs));
            }
            if (! empty($filters['tag']) && is_string($filters['tag'])) {
                $slugs = array_filter(explode(',', $filters['tag']));
                $query->whereHas('tags', fn ($q) => $q->whereIn('slug', $slugs));
            }
            if (isset($filters['featured'])) {
                $query->where('is_featured', filter_var($filters['featured'], FILTER_VALIDATE_BOOLEAN));
            }
        }

        match ($sort) {
            'published_at' => $query->orderBy('published_at'),
            '-published_at' => $query->orderByDesc('published_at'),
            default => abort(400, 'Invalid sort parameter.'),
        };

        $paginator = $query->paginate($perPage);

        return PostSummaryResource::collection($paginator)->response();
    }

    public function show(string $slug, Request $request): JsonResponse
    {
        $post = Post::query()
            ->published()
            ->where('slug', $slug)
            ->with(['author', 'featuredMedia', 'categories', 'tags', 'seoMeta'])
            ->firstOrFail();

        $categoryIds = $post->categories->pluck('id')->all();

        $related = Post::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->when($categoryIds !== [], fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $categoryIds)))
            ->with(['featuredMedia', 'categories', 'tags'])
            ->latest('published_at')
            ->limit(3)
            ->get();

        $prev = Post::query()
            ->published()
            ->where('published_at', '<', $post->published_at)
            ->orderByDesc('published_at')
            ->first(['title', 'slug']);

        $next = Post::query()
            ->published()
            ->where('published_at', '>', $post->published_at)
            ->orderBy('published_at')
            ->first(['title', 'slug']);

        return response()->json([
            'data' => array_merge(
                PostDetailResource::make($post)->resolve($request),
                [
                    'related' => PostSummaryResource::collection($related)->resolve($request),
                    'prev' => $prev ? ['title' => $prev->title, 'slug' => $prev->slug] : null,
                    'next' => $next ? ['title' => $next->title, 'slug' => $next->slug] : null,
                ],
            ),
        ]);
    }

    public function archive(): JsonResponse
    {
        $posts = Post::query()
            ->published()
            ->orderByDesc('published_at')
            ->get(['published_at']);

        $grouped = [];
        foreach ($posts as $post) {
            if (! $post->published_at) {
                continue;
            }
            $key = $post->published_at->format('Y-m');
            $grouped[$key] = ($grouped[$key] ?? 0) + 1;
        }

        $items = [];
        foreach ($grouped as $ym => $count) {
            [$year, $month] = explode('-', $ym);
            $items[] = [
                'year' => (int) $year,
                'month' => (int) $month,
                'count' => $count,
            ];
        }

        return response()->json(['data' => $items]);
    }
}
