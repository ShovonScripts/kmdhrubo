<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Content\PublishContent;
use App\Enums\ContentStatus;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class PublishDueContent extends Command
{
    protected $signature = 'content:publish-due';

    protected $description = 'Publish scheduled content whose published_at has arrived';

    public function handle(PublishContent $publishContent): int
    {
        $lock = Cache::lock('command:content:publish-due', 55);
        if (! $lock->get()) {
            return self::SUCCESS;
        }

        try {
            $count = 0;

            Post::query()
                ->where('status', ContentStatus::Scheduled->value)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->chunkById(50, function ($posts) use ($publishContent, &$count): void {
                    foreach ($posts as $post) {
                        $publishContent->handle($post, null, $post->published_at);
                        $count++;
                    }
                });

            $this->info("Published {$count} due item(s).");

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
