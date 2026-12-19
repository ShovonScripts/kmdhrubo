<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AchievementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->input('filter', []);

        $query = Achievement::query()
            ->published()
            ->with('category')
            ->orderByDesc('achieved_on');

        if (is_array($filters) && ! empty($filters['type']) && is_string($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        $items = $query->get()->map(fn (Achievement $a): array => [
            'title' => $a->title,
            'slug' => $a->slug,
            'type' => $a->type->value,
            'issuer' => $a->issuer,
            'achieved_on' => $a->achieved_on->format('Y-m-d'),
            'description' => $a->description,
            'url' => $a->url,
            'is_featured' => $a->is_featured,
        ])->all();

        return response()->json(['data' => $items]);
    }
}
