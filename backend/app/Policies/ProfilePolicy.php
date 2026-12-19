<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Profile;
use App\Models\User;

class ProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('profile.view_any');
    }

    public function view(User $user, Profile $profile): bool
    {
        return $user->can('profile.view');
    }

    public function create(User $user): bool
    {
        return $user->can('profile.create');
    }

    public function update(User $user, Profile $profile): bool
    {
        return $user->can('profile.update');
    }

    public function delete(User $user, Profile $profile): bool
    {
        return $user->can('profile.delete');
    }
}
