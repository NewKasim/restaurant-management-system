<?php

namespace App\Policies;

use App\Models\RestaurantTable;
use App\Models\User;

class RestaurantTablePolicy
{
    /** Floor view: Owner, Manager, Waiter. */
    public function viewAny(User $user): bool
    {
        return $user->can('manage tables');
    }

    /** Add / edit / delete tables: Owner, Manager. */
    public function create(User $user): bool
    {
        return $user->can('configure tables');
    }

    public function update(User $user, RestaurantTable $table): bool
    {
        return $user->can('configure tables');
    }

    /** Only a free table can be deleted. */
    public function delete(User $user, RestaurantTable $table): bool
    {
        return $user->can('configure tables') && $table->isFree();
    }

    /** Change free / occupied / reserved: Owner, Manager, Waiter. */
    public function changeStatus(User $user, RestaurantTable $table): bool
    {
        return $user->can('manage tables') && $table->is_active;
    }
}
