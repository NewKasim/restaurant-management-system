<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    /** Owner, Manager, Waiter. */
    public function viewAny(User $user): bool
    {
        return $user->can('manage reservations');
    }

    public function create(User $user): bool
    {
        return $user->can('manage reservations');
    }

    /** Edit / cancel / no-show: only while booked. */
    public function update(User $user, Reservation $reservation): bool
    {
        return $user->can('manage reservations') && $reservation->isBooked();
    }

    /** Seat = open a dine-in order for the booking. */
    public function seat(User $user, Reservation $reservation): bool
    {
        return $this->update($user, $reservation) && $user->can('manage orders');
    }
}
