<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Photo;
use App\Models\User;

class PhotoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('photo.view_any');
    }

    public function view(User $user, Photo $photo): bool
    {
        return $user->can('photo.view');
    }

    public function create(User $user): bool
    {
        return $user->can('photo.create');
    }

    public function update(User $user, Photo $photo): bool
    {
        return $user->can('photo.update');
    }

    public function delete(User $user, Photo $photo): bool
    {
        return $user->can('photo.delete');
    }

    public function restore(User $user, Photo $photo): bool
    {
        return $user->can('photo.restore');
    }

    public function forceDelete(User $user, Photo $photo): bool
    {
        return $user->can('photo.force_delete');
    }
}
