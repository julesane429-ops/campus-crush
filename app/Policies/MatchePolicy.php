<?php

namespace App\Policies;

use App\Models\Matche;
use App\Models\User;

/**
 * Autorisation d'accès aux conversations (anti-IDOR).
 *
 * Jusqu'ici chaque contrôleur refaisait son propre
 * `if ($match->user1_id !== $user->id && $match->user2_id !== $user->id)`.
 * Centraliser ici garantit qu'un nouvel endpoint `/matches/{id}/...` ne peut
 * pas oublier le contrôle : il suffit d'un `$this->authorize('view', $match)`.
 */
class MatchePolicy
{
    /** Membre du match (user1 ou user2). */
    public function view(User $user, Matche $match): bool
    {
        return $match->user1_id === $user->id || $match->user2_id === $user->id;
    }

    /** Lire/écrire dans la conversation : membre + non bloquée. */
    public function participate(User $user, Matche $match): bool
    {
        return $this->view($user, $match) && ! $match->isBlocked();
    }

    public function block(User $user, Matche $match): bool
    {
        return $this->view($user, $match);
    }

    public function report(User $user, Matche $match): bool
    {
        return $this->view($user, $match);
    }

    public function delete(User $user, Matche $match): bool
    {
        return $this->view($user, $match);
    }
}
