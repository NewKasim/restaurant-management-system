<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    /** Invoice register: Owner, Manager, Cashier. */
    public function viewAny(User $user): bool
    {
        return $user->can('manage billing');
    }

    /** View / print / PDF: billing staff and floor staff (to hand the bill to guests). */
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can('manage billing') || $user->can('manage orders');
    }
}
