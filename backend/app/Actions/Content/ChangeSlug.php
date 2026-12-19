<?php

declare(strict_types=1);

namespace App\Actions\Content;

use App\Enums\ContentStatus;
use App\Jobs\RevalidateFrontend;
use App\Models\Post;
use App\Models\Redirect;
use Illuminate\Support\Facades\DB;

class ChangeSlug
{
    public function handle(Post $post, string $newSlug): Post
    {
        $oldSlug = $post->slug;
        if ($oldSlug === $newSlug) {
            return $post;
        }

        return DB::transaction(function () use ($post, $oldSlug, $newSlug): Post {
            $post->forceFill(['slug' => $newSlug])->save();

            if ($post->status === ContentStatus::Published) {
                $fromPath = "/blog/{$oldSlug}";
                Redirect::query()->updateOrCreate(
                    ['from_path_hash' => hash('sha256', strtolower($fromPath))],
                    [
                        'from_path' => $fromPath,
                        'to_url' => "/blog/{$newSlug}",
                        'status_code' => 301,
                        'is_auto' => true,
                        'is_active' => true,
                        'note' => "Auto redirect from post #{$post->id} slug change",
                    ],
                );

                RevalidateFrontend::dispatch(['posts', 'post-list', "post:{$oldSlug}", "post:{$newSlug}", 'redirects', 'sitemap']);
            }

            return $post;
        });
    }
}
