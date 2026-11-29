<?php

namespace App\Policies;

use App\Models\MenuCategory;
use App\Models\User;

class MenuCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage menu');
    }

    public function create(User $user): bool
    {
        return $user->can('manage menu');
    }

    public function update(User $user, MenuCategory $category): bool
    {
        return $user->can('manage menu');
    }

    /** A category can be deleted only when it has no items (including soft deleted ones). */
    public function delete(User $user, MenuCategory $category): bool
    {
        return $user->can('manage menu')
            && ! $category->items()->withTrashed()->exists();
    }
}
