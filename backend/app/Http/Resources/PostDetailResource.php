<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Services\Tiptap\MediaReferenceExtractor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class PostDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $contentJson = $this->content_json;
        $contentMedia = [];

        if (is_array($contentJson)) {
            $ulids = app(MediaReferenceExtractor::class)->extract($contentJson);
            if ($ulids !== []) {
                $mediaItems = Media::query()->whereIn('ulid', $ulids)->get();
                foreach ($mediaItems as $item) {
                    $contentMedia[$item->ulid] = MediaResource::make($item)->resolve($request);
                }
            }
        }

        $frontendUrl = rtrim((string) config('kmdhrubo.domains.frontend', 'https://kmdhrubo.com'), '/');
        $seo = $this->seoMeta;

        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'published_at' => $this->published_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
            'word_count' => $this->word_count,
            'reading_time_minutes' => $this->reading_time_minutes,
            'is_featured' => $this->is_featured,
            'show_toc' => $this->show_toc,
            'featured_media' => $this->featuredMedia ? MediaResource::make($this->featuredMedia) : null,
            'featured_image_alt' => $this->featured_image_alt,
            'featured_image_caption' => $this->featured_image_caption,
            'featured_image_credit' => $this->featured_image_credit,
            'content' => $contentJson,
            'content_media' => (object) $contentMedia,
            'author' => $this->author ? [
                'name' => $this->author->name,
            ] : null,
            'categories' => $this->categories->map(fn (Category $cat): array => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
            ])->values()->all(),
            'tags' => $this->tags->map(fn (Tag $tag): array => [
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->values()->all(),
            'seo' => [
                'title' => $seo?->meta_title ?: $this->title,
                'description' => $seo?->meta_description ?: $this->excerpt,
                'canonical_url' => $seo?->canonical_url ?: "{$frontendUrl}/blog/{$this->slug}",
                'robots' => [
                    'index' => $seo ? $seo->robots_index : true,
                    'follow' => $seo ? $seo->robots_follow : true,
                ],
                'open_graph' => [
                    'title' => $seo?->og_title ?: $this->title,
                    'description' => $seo?->og_description ?: $this->excerpt,
                    'image' => $this->featuredMedia ? MediaResource::make($this->featuredMedia) : null,
                    'type' => 'article',
                ],
                'twitter' => [
                    'card' => $seo?->twitter_card ?: 'summary_large_image',
                ],
            ],
        ];
    }
}
