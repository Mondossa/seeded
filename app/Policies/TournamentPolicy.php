<?php

namespace App\Policies;

use App\Models\Tournament;
use App\Models\User;

class TournamentPolicy
{
    /**
     * Anyone (including guests) can view a tournament or its bracket.
     */
    public function view(?User $user, Tournament $tournament): bool
    {
        return true;
    }

    /**
     * Only the owner can generate the bracket.
     */
    public function generateBracket(User $user, Tournament $tournament): bool
    {
        return $tournament->user_id === $user->id;
    }

    /**
     * Only the owner can update/delete the tournament.
     */
    public function update(User $user, Tournament $tournament): bool
    {
        return $tournament->user_id === $user->id;
    }

    public function delete(User $user, Tournament $tournament): bool
    {
        return $tournament->user_id === $user->id;
    }

    /**
     * Only authenticated users can create a tournament.
     */
    public function create(User $user): bool
    {
        return true;
    }
}
