<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Only users with "manage users" permission (Owner) can see the staff/user list.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('manage users');
    }
}
