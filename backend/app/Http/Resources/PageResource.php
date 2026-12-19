<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Media;
use App\Models\Page;
use App\Services\Tiptap\MediaReferenceExtractor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Page
 */
class PageResource extends JsonResource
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
            'slug' => $this->slug,
            'template' => $this->template,
            'content' => $contentJson,
            'content_media' => (object) $contentMedia,
            'published_at' => $this->published_at?->toIso8601ZuluString(),
            'seo' => [
                'title' => $seo?->meta_title ?: $this->title,
                'description' => $seo?->meta_description,
                'canonical_url' => $seo?->canonical_url ?: ($this->slug === 'home' ? $frontendUrl : "{$frontendUrl}/{$this->slug}"),
                'robots' => [
                    'index' => $seo ? $seo->robots_index : true,
                    'follow' => $seo ? $seo->robots_follow : true,
                ],
                'twitter' => [
                    'card' => $seo?->twitter_card ?: 'summary_large_image',
                ],
            ],
        ];
    }
}
