<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\CategoryScope;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaxonomyController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        $scope = $request->string('scope')->toString();
        $query = Category::query()->orderBy('sort_order');

        if ($scope !== '' && CategoryScope::tryFrom($scope) !== null) {
            $query->where('scope', $scope);
        }

        $categories = $query->get()->map(fn (Category $c): array => [
            'id' => $c->id,
            'scope' => $c->scope->value,
            'name' => $c->name,
            'slug' => $c->slug,
            'description' => $c->description,
        ])->all();

        return response()->json(['data' => $categories]);
    }

    public function showCategory(string $scope, string $slug): JsonResponse
    {
        $category = Category::query()
            ->where('scope', $scope)
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $category->id,
                'scope' => $category->scope->value,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
            ],
        ]);
    }

    public function tags(): JsonResponse
    {
        $tags = Tag::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Tag $t): array => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
            ])->all();

        return response()->json(['data' => $tags]);
    }

    public function showTag(string $slug): JsonResponse
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ],
        ]);
    }
}
