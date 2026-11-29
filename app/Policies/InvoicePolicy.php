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

    /** Send the bill to the guest on WhatsApp: anyone who can see it, not for void bills. */
    public function share(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice) && ! $invoice->isVoid();
    }
}
