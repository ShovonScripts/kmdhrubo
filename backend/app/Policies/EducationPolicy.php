<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Education;
use App\Models\User;

class EducationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('education.view_any');
    }

    public function view(User $user, Education $education): bool
    {
        return $user->can('education.view');
    }

    public function create(User $user): bool
    {
        return $user->can('education.create');
    }

    public function update(User $user, Education $education): bool
    {
        return $user->can('education.update');
    }

    public function delete(User $user, Education $education): bool
    {
        return $user->can('education.delete');
    }

    public function restore(User $user, Education $education): bool
    {
        return $user->can('education.restore');
    }

    public function forceDelete(User $user, Education $education): bool
    {
        return $user->can('education.force_delete');
    }
}
