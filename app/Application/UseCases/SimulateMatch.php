<?php

namespace App\Application\UseCases;

use App\Domain\Services\MatchSimulator;
use App\Enums\MatchStatus;
use App\Models\TournamentMatch;
use Illuminate\Support\Facades\DB;

final class SimulateMatch
{
    private MatchSimulator $simulator;
    private RecordMatchResult $recordMatchResult;

    public function __construct(MatchSimulator $simulator, RecordMatchResult $recordMatchResult)
    {
        $this->simulator = $simulator;
        $this->recordMatchResult = $recordMatchResult;
    }

    /**
     * Simulates a tournament match, saves the play-by-play log, and records the result to advance the bracket.
     * Protected by database transactions and lockForUpdate.
     */
    public function execute(string $matchId): void
    {
        DB::transaction(function () use ($matchId) {
            // 1. Lock match for update to prevent concurrent simulation/recording
            $match = TournamentMatch::lockForUpdate()->findOrFail($matchId);

            if ($match->status !== MatchStatus::READY) {
                throw new \DomainException("This match is not ready or has already been completed.");
            }

            $home = $match->homeParticipant;
            $away = $match->awayParticipant;

            if (!$home || !$away) {
                throw new \DomainException("Cannot simulate a match without two active participants.");
            }

            // 2. Perform the probabilistic simulation
            $result = $this->simulator->simulate($home, $away);

            // 3. Save the generated simulation log
            $match->simulation_log = $result['log'];
            $match->save();

            // 4. Delegate to RecordMatchResult to record scores and advance winner
            $this->recordMatchResult->execute($matchId, $result['home_score'], $result['away_score']);
        });
    }
}
