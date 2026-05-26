<?php

namespace Database\Factories;

use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TournamentFactory extends Factory
{
    protected $model = Tournament::class;

    public function definition(): array
    {
        return [
            'name' => ucwords($this->faker->words(3, true)) . ' Cup',
            'format' => TournamentFormat::SINGLE_ELIMINATION,
            'participant_count' => 8,
            'status' => TournamentStatus::DRAFT,
            'user_id' => User::factory(),
            'version' => 1,
        ];
    }
}
