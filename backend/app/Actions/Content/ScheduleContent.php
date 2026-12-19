<?php

declare(strict_types=1);

namespace App\Actions\Content;

use App\Enums\ContentStatus;
use App\Models\Post;
use Carbon\CarbonInterface;
use DomainException;

class ScheduleContent
{
    public function __construct(private readonly SyncDerivedContent $syncDerived) {}

    public function handle(Post $post, CarbonInterface $scheduledAt): Post
    {
        if ($scheduledAt->lte(now())) {
            throw new DomainException('Scheduled time must be in the future.');
        }

        $derived = $this->syncDerived->prepare($post->content_json, forPublish: true);

        $post->forceFill([
            'content_html' => $derived['content_html'],
            'content_text' => $derived['content_text'],
            'word_count' => $derived['word_count'],
            'reading_time_minutes' => $post->reading_time_is_manual
                ? $post->reading_time_minutes
                : $derived['reading_time_minutes'],
            'status' => ContentStatus::Scheduled,
            'published_at' => $scheduledAt,
        ])->save();

        $this->syncDerived->syncInlineMedia($post, 'post', $post->content_json);

        return $post;
    }
}
