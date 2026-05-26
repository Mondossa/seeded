<?php

namespace App\Repositories;

use App\Models\Tournament;

interface TournamentRepositoryInterface
{
    /**
     * Finds a tournament by its unique UUID, eager loading participants and matches.
     */
    public function findById(string $id): ?Tournament;

    /**
     * Saves a tournament instance.
     */
    public function save(Tournament $tournament): void;
}
