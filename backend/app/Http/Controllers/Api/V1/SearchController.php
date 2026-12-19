<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SearchIndex;
use App\Models\SearchQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim($request->string('q')->toString());
        $type = $request->string('type')->toString();

        if (mb_strlen($q) < 2) {
            return response()->json(['data' => [], 'meta' => ['total' => 0, 'query' => $q]]);
        }

        $query = SearchIndex::query();

        if ($type !== '' && in_array($type, ['post', 'talk_show', 'publication', 'research', 'page'], true)) {
            $query->where('content_type', $type);
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $query->where(function ($sub) use ($q): void {
                $sub->whereRaw('MATCH(title, body) AGAINST(? IN BOOLEAN MODE)', [$q.'*'])
                    ->orWhere('title', 'like', "%{$q}%");
            });
        } else {
            $query->where(function ($sub) use ($q): void {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('body', 'like', "%{$q}%");
            });
        }

        $results = $query->orderByDesc('published_at')->limit(30)->get();

        SearchQuery::create([
            'normalized_query' => Str::limit(strtolower($q), 120, ''),
            'results_count' => $results->count(),
            'created_at' => now(),
        ]);

        $items = $results->map(fn (SearchIndex $row): array => [
            'content_type' => $row->content_type,
            'title' => $this->highlight(e($row->title), $q),
            'snippet' => $this->highlight(e(Str::limit((string) $row->body, 180)), $q),
            'url_path' => $row->url_path,
            'external_url' => $row->external_url,
            'published_at' => $row->published_at?->toIso8601ZuluString(),
        ])->all();

        return response()->json([
            'data' => $items,
            'meta' => [
                'total' => count($items),
                'query' => $q,
            ],
        ]);
    }

    private function highlight(string $escapedText, string $term): string
    {
        $quoted = preg_quote(e($term), '/');

        return (string) preg_replace("/({$quoted})/i", '<mark>$1</mark>', $escapedText);
    }
}
