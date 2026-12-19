<?php

declare(strict_types=1);

namespace App\Actions\Content;

use App\Enums\ContentStatus;
use App\Jobs\RevalidateFrontend;
use App\Models\Post;
use App\Services\Search\SearchIndexer;

class UnpublishContent
{
    public function __construct(private readonly SearchIndexer $searchIndexer) {}

    public function handle(Post $post): Post
    {
        $post->forceFill([
            'status' => ContentStatus::Draft,
        ])->save();

        $this->searchIndexer->remove('post', $post->id);
        RevalidateFrontend::dispatch(['posts', 'post-list', "post:{$post->slug}", 'home', 'sitemap']);

        return $post;
    }
}
