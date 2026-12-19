<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('contact.view_any');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->can('contact.view');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->can('contact.update');
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->can('contact.delete');
    }
}
