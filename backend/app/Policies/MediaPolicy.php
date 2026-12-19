<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('media.view_any') || $user->can('media.manage');
    }

    public function view(User $user, Media $media): bool
    {
        return $user->can('media.view') || $user->can('media.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('media.create') || $user->can('media.manage');
    }

    public function update(User $user, Media $media): bool
    {
        return $user->can('media.manage')
            || ($user->can('media.update') && $media->uploaded_by === $user->id);
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->can('media.manage')
            || ($user->can('media.delete') && $media->uploaded_by === $user->id);
    }

    public function restore(User $user, Media $media): bool
    {
        return $user->can('media.manage') || $user->can('media.restore');
    }

    public function forceDelete(User $user, Media $media): bool
    {
        return $user->can('media.manage') || $user->can('media.force_delete');
    }
}
