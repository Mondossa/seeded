<?php

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Models\Participant;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentWebTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
    }

    public function test_guest_cannot_access_dashboard_or_tournaments(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/tournaments/create')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_dashboard_and_creation(): void
    {
        $this->actingAs($this->user);

        $this->get('/dashboard')->assertStatus(200)->assertSeeText('Tournament Control Hub');
        $this->get('/tournaments/create')->assertStatus(200)->assertSee('New Tournament');
    }

    public function test_user_can_create_tournament(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/tournaments', [
            'name'              => 'Championship Cup',
            'format'            => TournamentFormat::SINGLE_ELIMINATION->value,
            'participant_count' => 4,
        ]);

        $this->assertDatabaseHas('tournaments', [
            'name'              => 'Championship Cup',
            'participant_count' => 4,
            'user_id'           => $this->user->id,
            'status'            => TournamentStatus::DRAFT->value,
        ]);

        $tournament = Tournament::where('name', 'Championship Cup')->first();
        $response->assertRedirect(route('tournaments.show', $tournament->id));
    }

    public function test_owner_can_add_participants(): void
    {
        $this->actingAs($this->user);

        $tournament = Tournament::factory()->create([
            'user_id'           => $this->user->id,
            'participant_count' => 4,
            'status'            => TournamentStatus::DRAFT,
        ]);

        $response = $this->post("/tournaments/{$tournament->id}/participants", [
            'name' => 'Fighter One',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('participants', [
            'tournament_id' => $tournament->id,
            'name'          => 'Fighter One',
            'seed_position' => 1,
        ]);

        // Status should transition from DRAFT to REGISTRATION on first participant
        $tournament->refresh();
        $this->assertEquals(TournamentStatus::REGISTRATION, $tournament->status);
    }

    public function test_non_owner_cannot_add_participants(): void
    {
        $this->actingAs($this->otherUser);

        $tournament = Tournament::factory()->create([
            'user_id'           => $this->user->id,
            'participant_count' => 4,
            'status'            => TournamentStatus::DRAFT,
        ]);

        $response = $this->post("/tournaments/{$tournament->id}/participants", [
            'name' => 'Intruder Player',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('participants', [
            'tournament_id' => $tournament->id,
            'name'          => 'Intruder Player',
        ]);
    }

    public function test_owner_can_generate_bracket(): void
    {
        $this->actingAs($this->user);

        $tournament = Tournament::factory()->create([
            'user_id'           => $this->user->id,
            'participant_count' => 2,
            'status'            => TournamentStatus::REGISTRATION,
        ]);

        Participant::factory()->create(['tournament_id' => $tournament->id, 'seed_position' => 1, 'name' => 'Player A']);
        Participant::factory()->create(['tournament_id' => $tournament->id, 'seed_position' => 2, 'name' => 'Player B']);

        $response = $this->post("/tournaments/{$tournament->id}/bracket");

        $response->assertRedirect();
        $tournament->refresh();

        $this->assertEquals(TournamentStatus::BRACKET_GENERATED, $tournament->status);
        $this->assertEquals(1, $tournament->matches()->count());
    }

    public function test_owner_can_record_match_result(): void
    {
        $this->actingAs($this->user);

        $tournament = Tournament::factory()->create([
            'user_id'           => $this->user->id,
            'participant_count' => 2,
            'status'            => TournamentStatus::REGISTRATION,
        ]);

        $p1 = Participant::factory()->create(['tournament_id' => $tournament->id, 'seed_position' => 1, 'name' => 'Player A']);
        $p2 = Participant::factory()->create(['tournament_id' => $tournament->id, 'seed_position' => 2, 'name' => 'Player B']);

        // Generate bracket so match exists
        $this->post("/tournaments/{$tournament->id}/bracket");
        $match = $tournament->matches()->first();

        $response = $this->post("/matches/{$match->id}/result", [
            'home_score' => 5,
            'away_score' => 3,
        ]);

        $response->assertRedirect();
        $match->refresh();
        $tournament->refresh();

        $this->assertEquals(MatchStatus::COMPLETED, $match->status);
        $this->assertEquals(5, $match->home_score);
        $this->assertEquals(3, $match->away_score);
        $this->assertEquals($p1->id, $match->winner_id);

        // Since it was the final match, the tournament completes
        $this->assertEquals(TournamentStatus::COMPLETED, $tournament->status);
    }

    public function test_non_owner_cannot_record_match_result(): void
    {
        $this->actingAs($this->otherUser);

        $tournament = Tournament::factory()->create([
            'user_id'           => $this->user->id,
            'participant_count' => 2,
            'status'            => TournamentStatus::REGISTRATION,
        ]);

        Participant::factory()->create(['tournament_id' => $tournament->id, 'seed_position' => 1, 'name' => 'Player A']);
        Participant::factory()->create(['tournament_id' => $tournament->id, 'seed_position' => 2, 'name' => 'Player B']);

        // Generate bracket (as owner)
        $this->actingAs($this->user);
        $this->post("/tournaments/{$tournament->id}/bracket");
        $match = $tournament->matches()->first();

        // Switch to intruder user to record scores
        $this->actingAs($this->otherUser);
        $response = $this->post("/matches/{$match->id}/result", [
            'home_score' => 5,
            'away_score' => 3,
        ]);

        $response->assertStatus(403);
        $match->refresh();
        $this->assertNotEquals(MatchStatus::COMPLETED, $match->status);
    }
}
