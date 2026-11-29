<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /** Payments register: Owner, Manager, Cashier. */
    public function viewAny(User $user): bool
    {
        return $user->can('manage payments');
    }

    /** Take payment on an unpaid / partially paid bill. */
    public function create(User $user, Invoice $invoice): bool
    {
        return $user->can('manage payments') && $invoice->isPayable();
    }

    /** Void a wrong payment entry: Owner, Manager, before the order is completed. */
    public function void(User $user, Payment $payment): bool
    {
        return $user->can('void invoices') && ! $payment->isVoid() && $payment->invoice->order->isBilled();
    }
}
