<?php

namespace App\Policies;

use App\Enums\KotStatus;
use App\Models\User;

/**
 * Kitchen / KOT abilities (registered as gates in AppServiceProvider).
 */
class KitchenPolicy
{
    /** Kitchen board: Owner, Manager, Kitchen. */
    public function viewKitchen(User $user): bool
    {
        return $user->can('view kitchen');
    }

    /** KOT print: kitchen staff or anyone taking orders. */
    public function printKot(User $user): bool
    {
        return $user->can('view kitchen') || $user->can('manage orders');
    }

    /**
     * Preparing / Ready are kitchen actions; Served is a floor action (waiter etc.).
     */
    public function updateKot(User $user, KotStatus $to): bool
    {
        return match ($to) {
            KotStatus::Preparing, KotStatus::Ready => $user->can('view kitchen'),
            KotStatus::Served => $user->can('manage orders'),
            KotStatus::Pending => false,
        };
    }
}
