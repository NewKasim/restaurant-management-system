<?php

namespace App\Policies;

use App\Models\Shift;
use App\Models\User;

class ShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage staff');
    }

    public function create(User $user): bool
    {
        return $user->can('manage staff');
    }

    public function update(User $user, Shift $shift): bool
    {
        return $user->can('manage staff');
    }

    /** Only a shift with no staff assigned can be deleted. */
    public function delete(User $user, Shift $shift): bool
    {
        return $user->can('manage staff') && ! $shift->users()->exists();
    }
}
