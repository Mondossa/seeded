<?php

namespace Database\Factories;

use App\Models\Participant;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

class ParticipantFactory extends Factory
{
    protected $model = Participant::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'name' => $this->faker->name,
            'seed_position' => 1,
        ];
    }
}
