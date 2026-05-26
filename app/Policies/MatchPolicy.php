<?php

namespace App\Policies;

use App\Models\TournamentMatch;
use App\Models\User;

class MatchPolicy
{
    /**
     * Anyone can view a match (bracket is public).
     */
    public function view(?User $user, TournamentMatch $match): bool
    {
        return true;
    }

    /**
     * Only the tournament owner can record the result for a match.
     * Eager-loaded `tournament` relationship avoids an extra query.
     */
    public function recordResult(User $user, TournamentMatch $match): bool
    {
        return $match->tournament->user_id === $user->id;
    }
}
