<?php

namespace App\Policies;

use App\Models\MenuItem;
use App\Models\User;

class MenuItemPolicy
{
    /** Kitchen can see the menu so it can mark items out of stock. */
    public function viewAny(User $user): bool
    {
        return $user->can('manage menu') || $user->can('view kitchen');
    }

    public function create(User $user): bool
    {
        return $user->can('manage menu');
    }

    public function update(User $user, MenuItem $item): bool
    {
        return $user->can('manage menu');
    }

    public function delete(User $user, MenuItem $item): bool
    {
        return $user->can('manage menu');
    }

    /** Owner, Manager and Kitchen can switch an item available / unavailable. */
    public function toggleAvailability(User $user, MenuItem $item): bool
    {
        return $user->can('manage menu') || $user->can('view kitchen');
    }
}
