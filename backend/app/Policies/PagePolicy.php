<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('page.view_any');
    }

    public function view(User $user, Page $page): bool
    {
        return $user->can('page.view');
    }

    public function create(User $user): bool
    {
        return $user->can('page.create');
    }

    public function update(User $user, Page $page): bool
    {
        return $user->can('page.update');
    }

    public function delete(User $user, Page $page): bool
    {
        return ! $page->is_system && $user->can('page.delete');
    }
}
