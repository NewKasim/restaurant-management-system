<?php

namespace App\Policies;

use App\Enums\Role;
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

    /** Staff module (list, attendance register, reports): Owner, Manager. */
    public function viewStaff(User $user): bool
    {
        return $user->can('manage staff');
    }

    public function createStaff(User $user): bool
    {
        return $user->can('manage staff');
    }

    /**
     * Owner can edit anyone. Manager can edit only Waiter / Kitchen / Cashier
     * (and their own profile via the Profile page).
     */
    public function updateStaff(User $user, User $staff): bool
    {
        if (! $user->can('manage staff')) {
            return false;
        }
        if ($user->hasRole(Role::Owner->value)) {
            return true;
        }

        return in_array($staff->primaryRole(), $this->assignableRoles($user), true);
    }

    /** Mark / correct attendance of a staff member. */
    public function markAttendance(User $user, User $staff): bool
    {
        return $user->can('manage staff') && ($user->id !== $staff->id || $user->hasRole(Role::Owner->value));
    }

    /**
     * Roles this user may give to staff.
     *
     * @return array<int, Role>
     */
    public function assignableRoles(User $user): array
    {
        if ($user->hasRole(Role::Owner->value)) {
            return Role::cases();
        }

        return $user->can('manage staff') ? [Role::Waiter, Role::Kitchen, Role::Cashier] : [];
    }
}
