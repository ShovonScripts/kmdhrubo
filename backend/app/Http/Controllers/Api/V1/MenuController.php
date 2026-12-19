<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    public function show(string $key): JsonResponse
    {
        $menu = Menu::query()
            ->where('key', $key)
            ->with(['items' => fn ($q) => $q->where('is_visible', true)->whereNull('parent_id')->with(['page', 'children' => fn ($c) => $c->where('is_visible', true)->with('page')])])
            ->firstOrFail();

        return response()->json([
            'data' => [
                'key' => $menu->key,
                'name' => $menu->name,
                'items' => $menu->items->map(fn (MenuItem $item): array => self::formatItem($item))->values()->all(),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public static function formatItem(MenuItem $item): array
    {
        return [
            'label' => $item->label,
            'url' => $item->url ?? ($item->page ? "/{$item->page->slug}" : '/'),
            'external' => $item->type === 'external',
            'new_tab' => $item->opens_in_new_tab,
            'children' => $item->relationLoaded('children')
                ? $item->children->map(fn (MenuItem $child): array => self::formatItem($child))->values()->all()
                : [],
        ];
    }
}
