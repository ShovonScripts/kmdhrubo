<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Redirect;
use App\Models\User;

class RedirectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('redirect.view_any');
    }

    public function view(User $user, Redirect $redirect): bool
    {
        return $user->can('redirect.view');
    }

    public function create(User $user): bool
    {
        return $user->can('redirect.create');
    }

    public function update(User $user, Redirect $redirect): bool
    {
        return $user->can('redirect.update');
    }

    public function delete(User $user, Redirect $redirect): bool
    {
        return $user->can('redirect.delete');
    }
}
