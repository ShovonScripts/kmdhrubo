<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\Post;
use App\Models\SearchIndex;

class SearchIndexer
{
    public function indexPost(Post $post): void
    {
        if ($post->status !== ContentStatus::Published || $post->trashed()) {
            $this->remove('post', $post->id);

            return;
        }

        SearchIndex::query()->updateOrCreate(
            ['searchable_type' => 'post', 'searchable_id' => $post->id],
            [
                'content_type' => 'post',
                'title' => $post->title,
                'body' => trim(implode(' ', array_filter([
                    $post->subtitle,
                    $post->excerpt,
                    $post->content_text,
                ]))),
                'url_path' => "/blog/{$post->slug}",
                'external_url' => null,
                'published_at' => $post->published_at,
            ],
        );
    }

    public function indexPage(Page $page): void
    {
        if ($page->status !== ContentStatus::Published || ! $page->show_in_search || $page->trashed()) {
            $this->remove('page', $page->id);

            return;
        }

        SearchIndex::query()->updateOrCreate(
            ['searchable_type' => 'page', 'searchable_id' => $page->id],
            [
                'content_type' => 'page',
                'title' => $page->title,
                'body' => (string) ($page->content_text ?? ''),
                'url_path' => $page->slug === 'home' ? '/' : "/{$page->slug}",
                'external_url' => null,
                'published_at' => $page->published_at,
            ],
        );
    }

    public function remove(string $searchableType, int $searchableId): void
    {
        SearchIndex::query()
            ->where('searchable_type', $searchableType)
            ->where('searchable_id', $searchableId)
            ->delete();
    }
}
