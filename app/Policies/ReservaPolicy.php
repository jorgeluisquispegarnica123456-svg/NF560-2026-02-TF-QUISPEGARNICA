<?php

namespace App\Policies;

use App\Models\Reserva;
use App\Models\User;

class ReservaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Guía', 'Turista'], 'web') || $user->hasAnyRole(['Admin', 'Guía', 'Turista']);
    }

    public function view(User $user, Reserva $reserva): bool
    {
        if ($user->hasAnyRole(['Admin', 'Guía'], 'web') || $user->hasAnyRole(['Admin', 'Guía'])) {
            return true;
        }

        return (int) $reserva->user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Turista'], 'web') || $user->hasAnyRole(['Admin', 'Turista']);
    }

    public function update(User $user, Reserva $reserva): bool
    {
        if ($user->hasAnyRole(['Admin', 'Guía'], 'web') || $user->hasAnyRole(['Admin', 'Guía'])) {
            return true;
        }

        return (int) $reserva->user_id === (int) $user->id;
    }

    public function delete(User $user, Reserva $reserva): bool
    {
        if ($user->hasRole('Admin', 'web') || $user->hasRole('Admin')) {
            return true;
        }

        return (int) $reserva->user_id === (int) $user->id;
    }
}
