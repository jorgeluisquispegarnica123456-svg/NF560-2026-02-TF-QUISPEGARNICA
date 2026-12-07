<?php

namespace App\Policies;

use App\Models\Resena;
use App\Models\User;

class ResenaPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Resena $resena): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Turista'], 'web') || $user->hasAnyRole(['Admin', 'Turista']);
    }

    public function update(User $user, Resena $resena): bool
    {
        if ($user->hasRole('Admin', 'web') || $user->hasRole('Admin')) {
            return true;
        }

        return (int) $resena->user_id === (int) $user->id;
    }

    public function delete(User $user, Resena $resena): bool
    {
        if ($user->hasRole('Admin', 'web') || $user->hasRole('Admin')) {
            return true;
        }

        return (int) $resena->user_id === (int) $user->id;
    }
}
