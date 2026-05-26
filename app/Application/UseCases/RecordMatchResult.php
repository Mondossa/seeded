<?php

namespace App\Application\UseCases;

use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Models\TournamentMatch;
use App\Models\Tournament;
use Illuminate\Support\Facades\DB;

final class RecordMatchResult
{
    /**
     * Records a match result, determines the winner, propagates them to the next match round,
     * and completes the tournament if it was the absolute Finals.
     *
     * Protected by strict DB transactions and database-level pessimistic locking (lockForUpdate)
     * to eliminate double-advancement race conditions.
     */
    public function execute(string $matchId, int $homeScore, int $awayScore): void
    {
        if ($homeScore < 0 || $awayScore < 0) {
            throw new \InvalidArgumentException("Scores cannot be negative.");
        }

        if ($homeScore === $awayScore) {
            throw new \DomainException("Single-elimination matches cannot end in a draw. A winner is required.");
        }

        DB::transaction(function () use ($matchId, $homeScore, $awayScore) {
            // 1. Pessimistic lock on the target match record
            $match = TournamentMatch::lockForUpdate()->findOrFail($matchId);

            if ($match->status !== MatchStatus::READY) {
                throw new \DomainException("This match is not ready or has already been completed.");
            }

            if (!$match->home_participant_id || !$match->away_participant_id) {
                throw new \DomainException("Cannot record result for a match without active participants.");
            }

            // 2. Record scores and determine winner
            $winnerId = ($homeScore > $awayScore) ? $match->home_participant_id : $match->away_participant_id;

            $match->home_score = $homeScore;
            $match->away_score = $awayScore;
            $match->winner_id = $winnerId;
            $match->status = MatchStatus::COMPLETED;
            $match->save();

            // 3. Propagate the winner to the next round if one exists
            if ($match->next_match_id) {
                $nextMatch = TournamentMatch::lockForUpdate()->findOrFail($match->next_match_id);

                if ($nextMatch->status === MatchStatus::COMPLETED) {
                    throw new \DomainException("Advancement target match has already been completed.");
                }

                $slot = $match->next_match_slot;
                if (!$slot) {
                    $slot = ($match->match_number % 2 !== 0) ? 'home' : 'away';
                }

                if ($slot === 'home') {
                    $nextMatch->home_participant_id = $winnerId;
                } else {
                    $nextMatch->away_participant_id = $winnerId;
                }

                // Transition next match status to READY if both slots are filled
                if ($nextMatch->home_participant_id && $nextMatch->away_participant_id) {
                    $nextMatch->status = MatchStatus::READY;
                }

                $nextMatch->save();
            }

            // 3b. Propagate the loser to the losers bracket if applicable
            if ($match->losers_match_id) {
                $losersMatch = TournamentMatch::lockForUpdate()->findOrFail($match->losers_match_id);

                if ($losersMatch->status === MatchStatus::COMPLETED) {
                    throw new \DomainException("Advancement losers target match has already been completed.");
                }

                $loserId = ($winnerId === $match->home_participant_id) ? $match->away_participant_id : $match->home_participant_id;

                $slot = $match->losers_match_slot ?: 'home';
                if ($slot === 'home') {
                    $losersMatch->home_participant_id = $loserId;
                } else {
                    $losersMatch->away_participant_id = $loserId;
                }

                // Transition losers match to READY if both slots are filled
                if ($losersMatch->home_participant_id && $losersMatch->away_participant_id) {
                    $losersMatch->status = MatchStatus::READY;
                }

                $losersMatch->save();
            }

            // 4. Handle Grand Finals Completion & Bracket Resets
            if (!$match->next_match_id) {
                $tournament = Tournament::lockForUpdate()->findOrFail($match->tournament_id);
                
                $isResetNeeded = false;
                if ($match->bracket_type === 'grand_final' && $match->match_number === 1) {
                    // Winner is away (from losers bracket) -> Reset is required!
                    if ($winnerId === $match->away_participant_id) {
                        // Find GF2 match if it exists
                        $gf2 = TournamentMatch::where('tournament_id', $tournament->id)
                            ->where('bracket_type', 'grand_final')
                            ->where('match_number', 2)
                            ->first();
                        
                        if ($gf2) {
                            $gf2->home_participant_id = $match->home_participant_id;
                            $gf2->away_participant_id = $match->away_participant_id;
                            $gf2->status = MatchStatus::READY;
                            $gf2->save();
                            $isResetNeeded = true;
                        }
                    }
                }

                if (!$isResetNeeded) {
                    // Complete tournament!
                    $tournament->status = TournamentStatus::COMPLETED;
                    $tournament->version += 1;
                    $tournament->save();

                    // If GF1 was won by Winners Champion, we can clean up/delete GF2 so it doesn't display as pending
                    if ($match->bracket_type === 'grand_final' && $match->match_number === 1) {
                        TournamentMatch::where('tournament_id', $tournament->id)
                            ->where('bracket_type', 'grand_final')
                            ->where('match_number', 2)
                            ->delete();
                    }
                }
            }
        });
    }
}
