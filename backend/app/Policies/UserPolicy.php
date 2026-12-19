<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('users.manage') || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $model): bool
    {
        if (! $user->can('users.manage')) {
            return false;
        }

        if ($model->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function delete(User $user, User $model): bool
    {
        if (! $user->can('users.manage') || $user->id === $model->id) {
            return false;
        }

        if ($model->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        if ($model->isSuperAdmin() && User::role('Super Admin')->where('is_active', true)->count() <= 1) {
            return false;
        }

        return true;
    }

    public function restore(User $user, User $model): bool
    {
        return $user->can('users.manage') && (! $model->isSuperAdmin() || $user->isSuperAdmin());
    }

    public function forceDelete(User $user, User $model): bool
    {
        return $this->delete($user, $model) && $user->isSuperAdmin();
    }
}
