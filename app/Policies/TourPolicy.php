<?php

namespace App\Policies;

use App\Models\Tour;
use App\Models\User;

class TourPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Tour $tour): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Guía'], 'web') || $user->hasAnyRole(['Admin', 'Guía']);
    }

    public function update(User $user, Tour $tour): bool
    {
        return $user->hasAnyRole(['Admin', 'Guía'], 'web') || $user->hasAnyRole(['Admin', 'Guía']);
    }

    public function delete(User $user, Tour $tour): bool
    {
        return $user->hasRole('Admin', 'web') || $user->hasRole('Admin');
    }
}
