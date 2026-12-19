<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ResearchProject;
use App\Models\User;

class ResearchProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('research.view_any');
    }

    public function view(User $user, ResearchProject $research): bool
    {
        return $user->can('research.view');
    }

    public function create(User $user): bool
    {
        return $user->can('research.create');
    }

    public function update(User $user, ResearchProject $research): bool
    {
        return $user->can('research.update');
    }

    public function delete(User $user, ResearchProject $research): bool
    {
        return $user->can('research.delete');
    }

    public function restore(User $user, ResearchProject $research): bool
    {
        return $user->can('research.restore');
    }

    public function forceDelete(User $user, ResearchProject $research): bool
    {
        return $user->can('research.force_delete');
    }
}
