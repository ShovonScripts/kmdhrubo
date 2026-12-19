<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ContentStatus;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('post.view_any');
    }

    public function view(User $user, Post $post): bool
    {
        return $user->can('post.view');
    }

    public function create(User $user): bool
    {
        return $user->can('post.create');
    }

    public function update(User $user, Post $post): bool
    {
        if ($user->can('post.publish')) {
            return $user->can('post.update');
        }

        return $user->can('post.update')
            && $post->author_id === $user->id
            && $post->status === ContentStatus::Draft;
    }

    public function publish(User $user, Post $post): bool
    {
        return $user->can('post.publish');
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->can('post.delete');
    }

    public function restore(User $user, Post $post): bool
    {
        return $user->can('post.restore');
    }

    public function forceDelete(User $user, Post $post): bool
    {
        return $user->can('post.force_delete');
    }
}
