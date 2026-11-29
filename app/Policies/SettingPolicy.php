<?php

namespace App\Policies;

use App\Models\User;

class SettingPolicy
{
    /**
     * Restaurant settings are editable by Owner only ("manage settings").
     */
    public function update(User $user): bool
    {
        return $user->can('manage settings');
    }
}
