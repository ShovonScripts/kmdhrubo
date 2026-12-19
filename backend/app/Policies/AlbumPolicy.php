<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Album;
use App\Models\User;

class AlbumPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('album.view_any');
    }

    public function view(User $user, Album $album): bool
    {
        return $user->can('album.view');
    }

    public function create(User $user): bool
    {
        return $user->can('album.create');
    }

    public function update(User $user, Album $album): bool
    {
        return $user->can('album.update');
    }

    public function delete(User $user, Album $album): bool
    {
        return $user->can('album.delete');
    }

    public function restore(User $user, Album $album): bool
    {
        return $user->can('album.restore');
    }

    public function forceDelete(User $user, Album $album): bool
    {
        return $user->can('album.force_delete');
    }
}
