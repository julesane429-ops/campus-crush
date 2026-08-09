<?php

namespace App\Policies;

use App\Models\AnonymousCrush;
use App\Models\User;

class AnonymousCrushPolicy
{
    /** Seule la cible peut révéler l'expéditeur, et une seule fois. */
    public function reveal(User $user, AnonymousCrush $crush): bool
    {
        return $crush->target_user_id === $user->id && ! $crush->is_revealed;
    }

    /** L'expéditeur et la cible peuvent consulter le crush. */
    public function view(User $user, AnonymousCrush $crush): bool
    {
        return $crush->sender_id === $user->id || $crush->target_user_id === $user->id;
    }
}
