<?php

declare(strict_types=1);

namespace App\Actions\Content;

use App\Enums\ContentStatus;
use App\Jobs\RevalidateFrontend;
use App\Models\ContentRevision;
use App\Models\Post;
use App\Models\User;
use App\Services\Search\SearchIndexer;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PublishContent
{
    public function __construct(
        private readonly SyncDerivedContent $syncDerived,
        private readonly SearchIndexer $searchIndexer,
    ) {}

    public function handle(Post $post, ?User $actor = null, ?CarbonInterface $publishedAt = null): Post
    {
        $derived = $this->syncDerived->prepare($post->content_json, forPublish: true);

        return DB::transaction(function () use ($post, $actor, $publishedAt, $derived): Post {
            $post->forceFill([
                'content_html' => $derived['content_html'],
                'content_text' => $derived['content_text'],
                'word_count' => $derived['word_count'],
                'reading_time_minutes' => $post->reading_time_is_manual
                    ? $post->reading_time_minutes
                    : $derived['reading_time_minutes'],
                'status' => ContentStatus::Published,
                'published_at' => $publishedAt ?? $post->published_at ?? now(),
            ])->save();

            $this->syncDerived->syncInlineMedia($post, 'post', $post->content_json);

            ContentRevision::create([
                'revisionable_type' => 'post',
                'revisionable_id' => $post->id,
                'user_id' => $actor?->id ?? $post->author_id,
                'kind' => 'publish',
                'snapshot' => [
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'content_json' => $post->content_json,
                ],
                'created_at' => now(),
            ]);

            $this->searchIndexer->indexPost($post);

            RevalidateFrontend::dispatch(['posts', 'post-list', "post:{$post->slug}", 'home', 'sitemap']);

            return $post;
        });
    }
}
