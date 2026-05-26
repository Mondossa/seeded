<?php

namespace Tests\Feature;

use App\Application\UseCases\GenerateBracket;
use App\Application\UseCases\SimulateMatch;
use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Models\Participant;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchSimulationTest extends TestCase
{
    use RefreshDatabase;

    private GenerateBracket $generateBracketUseCase;
    private SimulateMatch $simulateMatchUseCase;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->generateBracketUseCase = $this->app->make(GenerateBracket::class);
        $this->simulateMatchUseCase = $this->app->make(SimulateMatch::class);
        $this->user = User::factory()->create();
    }

    public function test_it_can_simulate_match_and_advance_winner(): void
    {
        $tournament = Tournament::factory()->create([
            'user_id' => $this->user->id,
            'participant_count' => 4,
            'status' => TournamentStatus::REGISTRATION,
        ]);

        for ($i = 1; $i <= 4; $i++) {
            Participant::factory()->create([
                'tournament_id' => $tournament->id,
                'seed_position' => $i,
                'name' => "Player $i",
                'skill_rating' => 50,
            ]);
        }

        $this->generateBracketUseCase->execute($tournament->id);

        // Round 1 Matches
        $r1m1 = $tournament->matches()->where('round', 1)->where('match_number', 1)->first();
        $this->assertEquals(MatchStatus::READY, $r1m1->status);
        $this->assertNull($r1m1->simulation_log);

        // Run simulation
        $this->simulateMatchUseCase->execute($r1m1->id);

        $r1m1->refresh();

        // Verify status and log
        $this->assertEquals(MatchStatus::COMPLETED, $r1m1->status);
        $this->assertNotNull($r1m1->winner_id);
        $this->assertIsArray($r1m1->simulation_log);
        $this->assertNotEmpty($r1m1->simulation_log);

        // Verify first event is kickoff and last event is victory
        $this->assertEquals('info', $r1m1->simulation_log[0]['type']);
        $this->assertStringContainsString('Kick-off', $r1m1->simulation_log[0]['event']);

        $logs = $r1m1->simulation_log;
        $lastLog = end($logs);
        $this->assertEquals('victory', $lastLog['type']);

        // Verify winner propagated to next round
        $r2m1 = $tournament->matches()->where('round', 2)->where('match_number', 1)->first();
        $this->assertEquals($r1m1->winner_id, $r2m1->home_participant_id);
    }

    public function test_it_prevents_simulating_completed_match(): void
    {
        $tournament = Tournament::factory()->create([
            'user_id' => $this->user->id,
            'participant_count' => 2,
            'status' => TournamentStatus::REGISTRATION,
        ]);

        Participant::factory()->create([
            'tournament_id' => $tournament->id,
            'seed_position' => 1,
            'name' => 'Player 1',
        ]);
        Participant::factory()->create([
            'tournament_id' => $tournament->id,
            'seed_position' => 2,
            'name' => 'Player 2',
        ]);

        $this->generateBracketUseCase->execute($tournament->id);

        $finals = $tournament->matches()->where('round', 1)->where('match_number', 1)->first();

        // Perform first simulation
        $this->simulateMatchUseCase->execute($finals->id);

        // Second simulation on the same match should fail
        $this->expectException(\DomainException::class);
        $this->simulateMatchUseCase->execute($finals->id);
    }

    public function test_it_prevents_simulating_match_without_participants(): void
    {
        $tournament = Tournament::factory()->create([
            'user_id' => $this->user->id,
            'participant_count' => 4,
            'status' => TournamentStatus::REGISTRATION,
        ]);

        for ($i = 1; $i <= 4; $i++) {
            Participant::factory()->create([
                'tournament_id' => $tournament->id,
                'seed_position' => $i,
                'name' => "Player $i",
            ]);
        }

        $this->generateBracketUseCase->execute($tournament->id);

        // Round 2 match (Finals) starts pending and has no participants yet
        $r2m1 = $tournament->matches()->where('round', 2)->where('match_number', 1)->first();
        $this->assertEquals(MatchStatus::PENDING, $r2m1->status);

        $this->expectException(\DomainException::class);
        $this->simulateMatchUseCase->execute($r2m1->id);
    }
}
