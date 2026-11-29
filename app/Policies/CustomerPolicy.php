<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    /** Customer list / profile / add / edit: Owner, Manager, Waiter, Cashier. */
    public function viewAny(User $user): bool
    {
        return $user->can('manage customers');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->can('manage customers');
    }

    /** Phone lookup while taking an order. */
    public function lookup(User $user): bool
    {
        return $user->can('manage customers') || $user->can('manage orders');
    }

    public function create(User $user): bool
    {
        return $user->can('manage customers');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->can('manage customers');
    }

    /** Only a customer without orders/bills; Owner, Manager. */
    public function delete(User $user, Customer $customer): bool
    {
        return $user->can('adjust loyalty')
            && ! $customer->orders()->exists()
            && ! $customer->invoices()->exists();
    }

    /** Manual +/- loyalty points: Owner, Manager. */
    public function adjustPoints(User $user, Customer $customer): bool
    {
        return $user->can('adjust loyalty');
    }
}
