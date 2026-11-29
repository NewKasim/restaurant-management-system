<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** Owner, Manager, Waiter, Cashier. */
    public function viewAny(User $user): bool
    {
        return $user->can('manage orders');
    }

    public function view(User $user, Order $order): bool
    {
        return $user->can('manage orders');
    }

    public function create(User $user): bool
    {
        return $user->can('manage orders');
    }

    public function addItems(User $user, Order $order): bool
    {
        return $user->can('manage orders') && $order->isOpen();
    }

    /** Remove a single item that the kitchen has not started yet. */
    public function cancelItem(User $user, Order $order): bool
    {
        return $user->can('manage orders') && $order->isOpen();
    }

    /** Cancelling a whole order: Owner, Manager only. */
    public function cancel(User $user, Order $order): bool
    {
        return $user->can('cancel orders') && $order->isOpen();
    }

    /** Closing an order is a billing action: Owner, Manager, Cashier. */
    public function complete(User $user, Order $order): bool
    {
        return $user->can('manage billing') && $order->isBilled();
    }

    /** Generate GST bill: Owner, Manager, Cashier, only while order is open. */
    public function bill(User $user, Order $order): bool
    {
        return $user->can('manage billing') && $order->isOpen() && $order->activeItems()->exists();
    }

    /** Void current unpaid bill: Owner, Manager. */
    public function voidBill(User $user, Order $order): bool
    {
        return $user->can('void invoices') && $order->isBilled();
    }
}
