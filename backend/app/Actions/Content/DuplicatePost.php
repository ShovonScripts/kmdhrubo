<?php

declare(strict_types=1);

namespace App\Actions\Content;

use App\Enums\ContentStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DuplicatePost
{
    public function handle(Post $post, ?User $actor = null): Post
    {
        return DB::transaction(function () use ($post, $actor): Post {
            $clone = $post->replicate(['slug', 'status', 'published_at', 'deleted_at']);
            $clone->author_id = $actor?->id ?? $post->author_id;
            $clone->title = Str::limit($post->title.' (Copy)', 180, '');
            $clone->slug = $this->uniqueSlug($post->slug.'-copy');
            $clone->status = ContentStatus::Draft;
            $clone->published_at = null;
            $clone->is_featured = false;
            $clone->save();

            $categories = $post->categories()->get();
            foreach ($categories as $category) {
                $clone->categories()->attach($category->id, [
                    'is_primary' => (bool) $category->pivot->is_primary,
                ]);
            }

            $clone->tags()->sync($post->tags()->pluck('tags.id')->all());

            return $clone;
        });
    }

    private function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base);
        $candidate = $slug;
        $i = 2;

        while (Post::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = "{$slug}-{$i}";
            $i++;
        }

        return $candidate;
    }
}
