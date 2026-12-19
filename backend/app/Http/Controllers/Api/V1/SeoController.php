<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\TalkShowMode;
use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Page;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\ResearchProject;
use App\Models\TalkShow;
use Illuminate\Http\JsonResponse;

class SeoController extends Controller
{
    public function sitemap(): JsonResponse
    {
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'https://kmdhrubo.com'), '/');
        $entries = [
            ['url' => $frontendUrl.'/', 'last_modified' => now()->toIso8601ZuluString()],
            ['url' => $frontendUrl.'/about', 'last_modified' => now()->toIso8601ZuluString()],
            ['url' => $frontendUrl.'/blog', 'last_modified' => now()->toIso8601ZuluString()],
            ['url' => $frontendUrl.'/talk-shows', 'last_modified' => now()->toIso8601ZuluString()],
            ['url' => $frontendUrl.'/publications', 'last_modified' => now()->toIso8601ZuluString()],
            ['url' => $frontendUrl.'/research', 'last_modified' => now()->toIso8601ZuluString()],
            ['url' => $frontendUrl.'/photography', 'last_modified' => now()->toIso8601ZuluString()],
            ['url' => $frontendUrl.'/achievements', 'last_modified' => now()->toIso8601ZuluString()],
        ];

        Post::query()
            ->published()
            ->with('seoMeta')
            ->latest('published_at')
            ->get()
            ->each(function (Post $post) use (&$entries, $frontendUrl): void {
                if ($post->seoMeta && ! $post->seoMeta->robots_index) {
                    return;
                }
                $entries[] = [
                    'url' => "{$frontendUrl}/blog/{$post->slug}",
                    'last_modified' => ($post->updated_at ?? $post->published_at)?->toIso8601ZuluString(),
                ];
            });

        TalkShow::query()
            ->published()
            ->where('mode', TalkShowMode::Embed->value)
            ->get()
            ->each(function (TalkShow $show) use (&$entries, $frontendUrl): void {
                $entries[] = [
                    'url' => "{$frontendUrl}/talk-shows/{$show->slug}",
                    'last_modified' => ($show->updated_at ?? $show->published_at)?->toIso8601ZuluString(),
                ];
            });

        ResearchProject::query()
            ->published()
            ->get()
            ->each(function (ResearchProject $project) use (&$entries, $frontendUrl): void {
                $entries[] = [
                    'url' => "{$frontendUrl}/research/{$project->slug}",
                    'last_modified' => ($project->updated_at ?? $project->published_at)?->toIso8601ZuluString(),
                ];
            });

        Album::query()
            ->published()
            ->get()
            ->each(function (Album $album) use (&$entries, $frontendUrl): void {
                $entries[] = [
                    'url' => "{$frontendUrl}/photography/albums/{$album->slug}",
                    'last_modified' => ($album->updated_at ?? $album->published_at)?->toIso8601ZuluString(),
                ];
            });

        Photo::query()
            ->published()
            ->get()
            ->each(function (Photo $photo) use (&$entries, $frontendUrl): void {
                $entries[] = [
                    'url' => "{$frontendUrl}/photography/photos/{$photo->slug}",
                    'last_modified' => ($photo->updated_at ?? $photo->published_at)?->toIso8601ZuluString(),
                ];
            });

        Page::query()
            ->published()
            ->where('slug', '!=', 'home')
            ->with('seoMeta')
            ->get()
            ->each(function (Page $page) use (&$entries, $frontendUrl): void {
                if ($page->seoMeta && ! $page->seoMeta->robots_index) {
                    return;
                }
                $entries[] = [
                    'url' => "{$frontendUrl}/{$page->slug}",
                    'last_modified' => ($page->updated_at ?? $page->published_at)?->toIso8601ZuluString(),
                ];
            });

        return response()->json(['data' => $entries]);
    }

    public function feed(): JsonResponse
    {
        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'https://kmdhrubo.com'), '/');

        $items = Post::query()
            ->published()
            ->with('author')
            ->latest('published_at')
            ->limit(20)
            ->get()
            ->map(fn (Post $post): array => [
                'title' => $post->title,
                'url' => "{$frontendUrl}/blog/{$post->slug}",
                'excerpt' => $post->excerpt,
                'content_html' => $post->content_html,
                'published_at' => $post->published_at?->toIso8601ZuluString(),
                'author' => $post->author?->name ?? 'KM Dhrubo',
            ])
            ->all();

        return response()->json(['data' => $items]);
    }

    public function redirects(): JsonResponse
    {
        $items = Redirect::query()
            ->where('is_active', true)
            ->get(['from_path', 'to_url', 'status_code'])
            ->map(fn (Redirect $r): array => [
                'from_path' => $r->from_path,
                'to_url' => $r->to_url,
                'status_code' => $r->status_code,
            ])
            ->all();

        return response()->json(['data' => $items]);
    }
}
