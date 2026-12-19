<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Achievement;
use App\Models\User;

class AchievementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('achievement.view_any');
    }

    public function view(User $user, Achievement $achievement): bool
    {
        return $user->can('achievement.view');
    }

    public function create(User $user): bool
    {
        return $user->can('achievement.create');
    }

    public function update(User $user, Achievement $achievement): bool
    {
        return $user->can('achievement.update');
    }

    public function delete(User $user, Achievement $achievement): bool
    {
        return $user->can('achievement.delete');
    }

    public function restore(User $user, Achievement $achievement): bool
    {
        return $user->can('achievement.restore');
    }

    public function forceDelete(User $user, Achievement $achievement): bool
    {
        return $user->can('achievement.force_delete');
    }
}
