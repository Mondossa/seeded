<?php

namespace Tests\Feature;

use App\Application\UseCases\GenerateBracket;
use App\Application\UseCases\RecordMatchResult;
use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Models\Participant;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BracketAdvancementTest extends TestCase
{
    use RefreshDatabase;

    private GenerateBracket $generateBracketUseCase;
    private RecordMatchResult $recordMatchResultUseCase;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->generateBracketUseCase = $this->app->make(GenerateBracket::class);
        $this->recordMatchResultUseCase = $this->app->make(RecordMatchResult::class);
        $this->user = User::factory()->create();
    }

    public function test_it_can_generate_bracket_with_even_power_of_two_participants(): void
    {
        $tournament = Tournament::factory()->create([
            'user_id' => $this->user->id,
            'participant_count' => 8,
            'status' => TournamentStatus::REGISTRATION,
        ]);

        // Register 8 participants
        for ($i = 1; $i <= 8; $i++) {
            Participant::factory()->create([
                'tournament_id' => $tournament->id,
                'seed_position' => $i,
                'name' => "Player $i",
            ]);
        }

        $this->generateBracketUseCase->execute($tournament->id);

        $tournament->refresh();
        $this->assertEquals(TournamentStatus::BRACKET_GENERATED, $tournament->status);

        // N-1 = 7 matches total
        $this->assertEquals(7, $tournament->matches()->count());

        // Round 1: 4 matches, all READY
        $round1 = $tournament->matches()->where('round', 1)->get();
        $this->assertCount(4, $round1);
        foreach ($round1 as $match) {
            $this->assertEquals(MatchStatus::READY, $match->status);
            $this->assertFalse($match->is_bye);
            $this->assertNotNull($match->home_participant_id);
            $this->assertNotNull($match->away_participant_id);
        }

        // Round 2 (Semis): 2 matches, all PENDING
        $round2 = $tournament->matches()->where('round', 2)->get();
        $this->assertCount(2, $round2);
        foreach ($round2 as $match) {
            $this->assertEquals(MatchStatus::PENDING, $match->status);
            $this->assertNull($match->home_participant_id);
            $this->assertNull($match->away_participant_id);
        }
    }

    public function test_it_can_generate_bracket_with_byes_for_non_power_of_two_participants(): void
    {
        $tournament = Tournament::factory()->create([
            'user_id' => $this->user->id,
            'participant_count' => 5,
            'status' => TournamentStatus::REGISTRATION,
        ]);

        // Register 5 participants (seeds 1 to 5)
        for ($i = 1; $i <= 5; $i++) {
            Participant::factory()->create([
                'tournament_id' => $tournament->id,
                'seed_position' => $i,
                'name' => "Player $i",
            ]);
        }

        $this->generateBracketUseCase->execute($tournament->id);

        $tournament->refresh();
        $this->assertEquals(TournamentStatus::BRACKET_GENERATED, $tournament->status);

        // Next power of 2 is 8. Byes = 8 - 5 = 3 byes.
        // Total matches = 7.
        $this->assertEquals(7, $tournament->matches()->count());

        // In 8-slot seeding order: [1, 8, 5, 4, 3, 6, 7, 2]
        // Seeds 6, 7, 8 are Byes.
        // Match 1: Seed 1 vs Seed 8 (Bye) -> Bye match, completed, Seed 1 advances
        // Match 2: Seed 5 vs Seed 4       -> Ready match
        // Match 3: Seed 3 vs Seed 6 (Bye) -> Bye match, completed, Seed 3 advances
        // Match 4: Seed 7 (Bye) vs Seed 2 -> Bye match, completed, Seed 2 advances

        $byes = $tournament->matches()->where('round', 1)->where('is_bye', true)->get();
        $this->assertCount(3, $byes);
        foreach ($byes as $match) {
            $this->assertEquals(MatchStatus::COMPLETED, $match->status);
            $this->assertNotNull($match->winner_id);
        }

        $ready = $tournament->matches()->where('round', 1)->where('status', MatchStatus::READY)->first();
        $this->assertNotNull($ready);
        $this->assertEquals(5, $ready->homeParticipant->seed_position);
        $this->assertEquals(4, $ready->awayParticipant->seed_position);

        // Winners of byes immediately propagated to Round 2!
        // Semifinals (Round 2) should have advanced players in slots.
        $round2Matches = $tournament->matches()->where('round', 2)->get();
        $this->assertCount(2, $round2Matches);

        // Match 1 of Round 2: (Winner of R1M1 vs Winner of R1M2)
        // R1M1 is Seed 1 (Bye winner). R1M2 is not finished yet.
        // So R2M1 should have Seed 1 in home_participant_id, and away is null. Status: PENDING.
        $r2m1 = $tournament->matches()->where('round', 2)->where('match_number', 1)->first();
        $this->assertNotNull($r2m1);
        $this->assertEquals(1, $r2m1->homeParticipant->seed_position);
        $this->assertNull($r2m1->away_participant_id);
        $this->assertEquals(MatchStatus::PENDING, $r2m1->status);

        // Match 2 of Round 2: (Winner of R1M3 vs Winner of R1M4)
        // R1M3 is Seed 3 (Bye winner). R1M4 is Seed 2 (Bye winner).
        // So R2M2 should have Seed 3 (home) and Seed 2 (away). Status: READY!
        $r2m2 = $tournament->matches()->where('round', 2)->where('match_number', 2)->first();
        $this->assertNotNull($r2m2);
        $this->assertEquals(3, $r2m2->homeParticipant->seed_position);
        $this->assertEquals(2, $r2m2->awayParticipant->seed_position);
        $this->assertEquals(MatchStatus::READY, $r2m2->status);
    }

    public function test_it_advances_winner_to_next_round_when_match_result_is_recorded(): void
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

        // Matches: R1M1 (Seed 1 vs 4), R1M2 (Seed 3 vs 2), R2M1 (Finals)
        $r1m1 = $tournament->matches()->where('round', 1)->where('match_number', 1)->first();
        $r1m2 = $tournament->matches()->where('round', 1)->where('match_number', 2)->first();
        $r2m1 = $tournament->matches()->where('round', 2)->where('match_number', 1)->first();

        $this->assertEquals(MatchStatus::READY, $r1m1->status);
        $this->assertEquals(MatchStatus::READY, $r1m2->status);
        $this->assertEquals(MatchStatus::PENDING, $r2m1->status);

        // Record Match 1: Player 1 beats Player 4 (3 - 1)
        $this->recordMatchResultUseCase->execute($r1m1->id, 3, 1);

        $r1m1->refresh();
        $r2m1->refresh();

        $this->assertEquals(MatchStatus::COMPLETED, $r1m1->status);
        $this->assertEquals(3, $r1m1->home_score);
        $this->assertEquals(1, $r1m1->away_score);
        $this->assertEquals($r1m1->home_participant_id, $r1m1->winner_id);

        // Winner propagated to home slot of R2M1, still PENDING
        $this->assertEquals($r1m1->winner_id, $r2m1->home_participant_id);
        $this->assertNull($r2m1->away_participant_id);
        $this->assertEquals(MatchStatus::PENDING, $r2m1->status);

        // Record Match 2: Player 2 beats Player 3 (1 - 5) -> wait, Player 2 is away
        // If score is 1 - 5, Player 2 (away) wins!
        $this->recordMatchResultUseCase->execute($r1m2->id, 1, 5);

        $r1m2->refresh();
        $r2m1->refresh();

        $this->assertEquals(MatchStatus::COMPLETED, $r1m2->status);
        $this->assertEquals($r1m2->away_participant_id, $r1m2->winner_id);

        // Winner propagated to away slot of R2M1, which is now READY
        $this->assertEquals($r1m2->winner_id, $r2m1->away_participant_id);
        $this->assertEquals(MatchStatus::READY, $r2m1->status);
    }

    public function test_it_completes_tournament_when_finals_result_is_recorded(): void
    {
        $tournament = Tournament::factory()->create([
            'user_id' => $this->user->id,
            'participant_count' => 2,
            'status' => TournamentStatus::REGISTRATION,
        ]);

        for ($i = 1; $i <= 2; $i++) {
            Participant::factory()->create([
                'tournament_id' => $tournament->id,
                'seed_position' => $i,
                'name' => "Player $i",
            ]);
        }

        $this->generateBracketUseCase->execute($tournament->id);

        // Final match: R1M1 (Seed 1 vs 2)
        $finals = $tournament->matches()->where('round', 1)->where('match_number', 1)->first();
        $this->assertEquals(MatchStatus::READY, $finals->status);

        // Record Finals: Seed 1 beats Seed 2 (10 - 8)
        $this->recordMatchResultUseCase->execute($finals->id, 10, 8);

        $finals->refresh();
        $tournament->refresh();

        $this->assertEquals(MatchStatus::COMPLETED, $finals->status);
        $this->assertEquals($finals->home_participant_id, $finals->winner_id);
        $this->assertEquals(TournamentStatus::COMPLETED, $tournament->status);
    }

    public function test_it_prevents_double_advancement_race_conditions(): void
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

        // First submit: Should succeed
        $this->recordMatchResultUseCase->execute($finals->id, 10, 8);

        // Second submit: Should throw DomainException (already completed)
        $this->expectException(\DomainException::class);
        $this->recordMatchResultUseCase->execute($finals->id, 12, 10);
    }
}
