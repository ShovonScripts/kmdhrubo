<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TalkShow;
use App\Models\User;

class TalkShowPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('talk_show.view_any');
    }

    public function view(User $user, TalkShow $talkShow): bool
    {
        return $user->can('talk_show.view');
    }

    public function create(User $user): bool
    {
        return $user->can('talk_show.create');
    }

    public function update(User $user, TalkShow $talkShow): bool
    {
        return $user->can('talk_show.update');
    }

    public function delete(User $user, TalkShow $talkShow): bool
    {
        return $user->can('talk_show.delete');
    }

    public function restore(User $user, TalkShow $talkShow): bool
    {
        return $user->can('talk_show.restore');
    }

    public function forceDelete(User $user, TalkShow $talkShow): bool
    {
        return $user->can('talk_show.force_delete');
    }
}
