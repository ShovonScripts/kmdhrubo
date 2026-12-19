<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PageResource;
use App\Http\Resources\PostDetailResource;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreviewController extends Controller
{
    public function show(string $type, int $id, Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->tokenCan('preview:read')) {
            abort(403, 'Missing preview:read ability.');
        }

        return match ($type) {
            'post' => response()->json([
                'data' => PostDetailResource::make(
                    Post::query()->with(['author', 'featuredMedia', 'categories', 'tags', 'seoMeta'])->findOrFail($id)
                ),
            ]),
            'page' => response()->json([
                'data' => PageResource::make(
                    Page::query()->with('seoMeta')->findOrFail($id)
                ),
            ]),
            default => abort(404),
        };
    }
}
