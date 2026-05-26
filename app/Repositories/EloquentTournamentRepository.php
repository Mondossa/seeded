<?php

namespace App\Repositories;

use App\Models\Tournament;

final class EloquentTournamentRepository implements TournamentRepositoryInterface
{
    /**
     * Finds a tournament by its unique UUID, eager loading participants and matches with their relationships.
     */
    public function findById(string $id): ?Tournament
    {
        return Tournament::with([
            'participants',
            'matches.homeParticipant',
            'matches.awayParticipant',
            'matches.winner',
        ])->find($id);
    }

    /**
     * Saves a tournament instance.
     */
    public function save(Tournament $tournament): void
    {
        $tournament->save();
    }
}
