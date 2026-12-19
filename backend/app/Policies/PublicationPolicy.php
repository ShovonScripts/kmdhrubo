<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Publication;
use App\Models\User;

class PublicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('publication.view_any');
    }

    public function view(User $user, Publication $publication): bool
    {
        return $user->can('publication.view');
    }

    public function create(User $user): bool
    {
        return $user->can('publication.create');
    }

    public function update(User $user, Publication $publication): bool
    {
        return $user->can('publication.update');
    }

    public function delete(User $user, Publication $publication): bool
    {
        return $user->can('publication.delete');
    }

    public function restore(User $user, Publication $publication): bool
    {
        return $user->can('publication.restore');
    }

    public function forceDelete(User $user, Publication $publication): bool
    {
        return $user->can('publication.force_delete');
    }
}
