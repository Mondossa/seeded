<?php

namespace Database\Factories;

use App\Enums\MatchStatus;
use App\Models\TournamentMatch;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

class MatchFactory extends Factory
{
    protected $model = TournamentMatch::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'round' => 1,
            'match_number' => 1,
            'home_participant_id' => null,
            'away_participant_id' => null,
            'winner_id' => null,
            'home_score' => null,
            'away_score' => null,
            'status' => MatchStatus::PENDING,
            'is_bye' => false,
            'next_match_id' => null,
        ];
    }
}
