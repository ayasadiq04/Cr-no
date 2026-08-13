<?php

namespace App\Policies;

use App\Models\RendezVous;
use App\Models\User;

class RendezVousPolicy
{
    /**
     * Un utilisateur peut voir ses propres rendez-vous.
     */
    public function view(?User $user, RendezVous $rendezVous): bool
    {
        return $user !== null
            && ($user->id === $rendezVous->user_id || $user->isAdmin());
    }

    /**
     * Un client peut annuler uniquement ses propres rendez-vous.
     * L'administrateur est également autorisé dans un souci de gestion.
     */
    public function cancel(?User $user, RendezVous $rendezVous): bool
    {
        return $user !== null
            && ($user->id === $rendezVous->user_id || $user->isAdmin());
    }
}
