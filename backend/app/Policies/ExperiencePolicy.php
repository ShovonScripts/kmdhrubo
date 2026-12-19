<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Experience;
use App\Models\User;

class ExperiencePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('experience.view_any');
    }

    public function view(User $user, Experience $experience): bool
    {
        return $user->can('experience.view');
    }

    public function create(User $user): bool
    {
        return $user->can('experience.create');
    }

    public function update(User $user, Experience $experience): bool
    {
        return $user->can('experience.update');
    }

    public function delete(User $user, Experience $experience): bool
    {
        return $user->can('experience.delete');
    }

    public function restore(User $user, Experience $experience): bool
    {
        return $user->can('experience.restore');
    }

    public function forceDelete(User $user, Experience $experience): bool
    {
        return $user->can('experience.force_delete');
    }
}
