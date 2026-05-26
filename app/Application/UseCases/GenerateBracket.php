<?php

namespace App\Application\UseCases;

use App\Domain\Services\SeedingGenerator;
use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Models\TournamentMatch;
use App\Models\Tournament;
use App\Repositories\TournamentRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GenerateBracket
{
    private TournamentRepositoryInterface $repository;
    private SeedingGenerator $seedingGenerator;

    public function __construct(
        TournamentRepositoryInterface $repository,
        SeedingGenerator $seedingGenerator
    ) {
        $this->repository = $repository;
        $this->seedingGenerator = $seedingGenerator;
    }

    /**
     * Generates a balanced bracket for the given tournament UUID.
     */
    public function execute(string $tournamentId): void
    {
        DB::transaction(function () use ($tournamentId) {
            $tournament = $this->repository->findById($tournamentId);

            if (!$tournament) {
                throw new \InvalidArgumentException("Tournament not found.");
            }

            if (!$tournament->status->canGenerateBracket()) {
                throw new \DomainException("Cannot generate bracket in the current tournament status.");
            }

            $participants = $tournament->participants;
            $participantCount = $participants->count();

            if ($participantCount < 2) {
                throw new \DomainException("A tournament requires at least 2 participants to generate a bracket.");
            }

            $bracketSize = $this->seedingGenerator->nextPowerOfTwo($participantCount);

            // Group participants by their seed position for O(1) lookup
            $participantsBySeed = $participants->keyBy('seed_position');

            // Fetch standard balanced seeding positions
            $seedingOrder = $this->seedingGenerator->generateStandardOrder($bracketSize);

            if ($tournament->format->value === 'double_elimination') {
                $this->generateDoubleElimination($tournament, $participantsBySeed, $seedingOrder);
            } else {
                $this->generateSingleElimination($tournament, $participantsBySeed, $seedingOrder);
            }

            // Transition tournament state
            $tournament->status = TournamentStatus::BRACKET_GENERATED;
            $this->repository->save($tournament);
        });
    }

    /**
     * Generates standard Single Elimination bracket structure.
     */
    private function generateSingleElimination(Tournament $tournament, $participantsBySeed, array $seedingOrder): void
    {
        $bracketSize = count($seedingOrder);
        $totalRounds = log($bracketSize, 2);
        $matchesByRound = [];

        for ($round = $totalRounds; $round >= 1; $round--) {
            $matchCountInRound = $bracketSize / pow(2, $round);
            $matchesByRound[$round] = [];

            for ($matchNum = 1; $matchNum <= $matchCountInRound; $matchNum++) {
                $nextMatchId = null;
                $nextMatchSlot = null;

                if ($round < $totalRounds) {
                    $nextMatchNum = ceil($matchNum / 2);
                    $nextMatch = $matchesByRound[$round + 1][$nextMatchNum] ?? null;
                    $nextMatchId = $nextMatch?->id;
                    $nextMatchSlot = ($matchNum % 2 !== 0) ? 'home' : 'away';
                }

                $newId = Str::uuid()->toString();
                $match = TournamentMatch::create([
                    'id' => $newId,
                    'tournament_id' => $tournament->id,
                    'round' => $round,
                    'bracket_type' => 'winners',
                    'match_number' => $matchNum,
                    'home_participant_id' => null,
                    'away_participant_id' => null,
                    'winner_id' => null,
                    'home_score' => null,
                    'away_score' => null,
                    'status' => MatchStatus::PENDING,
                    'is_bye' => false,
                    'next_match_id' => $nextMatchId,
                    'next_match_slot' => $nextMatchSlot,
                ]);

                $matchesByRound[$round][$matchNum] = $match;
            }
        }

        // Populate Round 1 with participants and handle Byes
        $round1Matches = $matchesByRound[1];
        foreach ($round1Matches as $matchNum => $match) {
            $homeSeed = $seedingOrder[($matchNum * 2) - 2];
            $awaySeed = $seedingOrder[($matchNum * 2) - 1];

            $homeParticipant = $participantsBySeed->get($homeSeed);
            $awayParticipant = $participantsBySeed->get($awaySeed);

            if ($homeParticipant && $awayParticipant) {
                $match->home_participant_id = $homeParticipant->id;
                $match->away_participant_id = $awayParticipant->id;
                $match->status = MatchStatus::READY;
                $match->save();
            } elseif ($homeParticipant) {
                $match->home_participant_id = $homeParticipant->id;
                $match->winner_id = $homeParticipant->id;
                $match->is_bye = true;
                $match->status = MatchStatus::COMPLETED;
                $match->save();

                $this->propagateWinner($match, $homeParticipant->id, $matchesByRound);
            } elseif ($awayParticipant) {
                $match->away_participant_id = $awayParticipant->id;
                $match->winner_id = $awayParticipant->id;
                $match->is_bye = true;
                $match->status = MatchStatus::COMPLETED;
                $match->save();

                $this->propagateWinner($match, $awayParticipant->id, $matchesByRound);
            }
        }
    }

    /**
     * Generates a fully linked Double Elimination bracket structure.
     */
    private function generateDoubleElimination(Tournament $tournament, $participantsBySeed, array $seedingOrder): void
    {
        $bracketSize = count($seedingOrder);
        $totalWinnersRounds = log($bracketSize, 2);

        // 1. Generate all Winners Bracket Matches (Round 1 to Winners Finals)
        $winnersMatches = [];
        for ($round = $totalWinnersRounds; $round >= 1; $round--) {
            $matchCount = $bracketSize / pow(2, $round);
            $winnersMatches[$round] = [];

            for ($matchNum = 1; $matchNum <= $matchCount; $matchNum++) {
                $nextMatchId = null;
                $nextMatchSlot = null;

                if ($round < $totalWinnersRounds) {
                    $nextMatchNum = ceil($matchNum / 2);
                    $nextMatch = $winnersMatches[$round + 1][$nextMatchNum] ?? null;
                    $nextMatchId = $nextMatch?->id;
                    $nextMatchSlot = ($matchNum % 2 !== 0) ? 'home' : 'away';
                }

                $match = TournamentMatch::create([
                    'tournament_id' => $tournament->id,
                    'bracket_type' => 'winners',
                    'round' => $round,
                    'match_number' => $matchNum,
                    'home_participant_id' => null,
                    'away_participant_id' => null,
                    'winner_id' => null,
                    'status' => MatchStatus::PENDING,
                    'is_bye' => false,
                    'next_match_id' => $nextMatchId,
                    'next_match_slot' => $nextMatchSlot,
                ]);
                $winnersMatches[$round][$matchNum] = $match;
            }
        }

        // 2. Generate all Losers Bracket Matches
        $totalLosersRounds = 2 * $totalWinnersRounds - 2;
        $losersMatches = [];
        
        for ($round = 1; $round <= $totalLosersRounds; $round++) {
            $wRound = ceil($round / 2);
            $matchCount = $bracketSize / pow(2, $wRound + 1);
            $losersMatches[$round] = [];

            for ($matchNum = 1; $matchNum <= $matchCount; $matchNum++) {
                $nextMatchSlot = null;

                if ($round < $totalLosersRounds) {
                    if ($round % 2 !== 0) {
                        $nextMatchSlot = 'home';
                    } else {
                        $nextMatchSlot = ($matchNum % 2 !== 0) ? 'home' : 'away';
                    }
                }

                $match = TournamentMatch::create([
                    'tournament_id' => $tournament->id,
                    'bracket_type' => 'losers',
                    'round' => $round,
                    'match_number' => $matchNum,
                    'home_participant_id' => null,
                    'away_participant_id' => null,
                    'winner_id' => null,
                    'status' => MatchStatus::PENDING,
                    'is_bye' => false,
                    'next_match_id' => null,
                    'next_match_slot' => $nextMatchSlot,
                ]);
                $losersMatches[$round][$matchNum] = $match;
            }
        }

        // Link losers bracket matches next_match_id sequentially
        for ($round = 1; $round < $totalLosersRounds; $round++) {
            $matchCount = count($losersMatches[$round]);
            for ($matchNum = 1; $matchNum <= $matchCount; $matchNum++) {
                $match = $losersMatches[$round][$matchNum];
                if ($round % 2 !== 0) {
                    $nextMatch = $losersMatches[$round + 1][$matchNum] ?? null;
                } else {
                    $nextMatch = $losersMatches[$round + 1][ceil($matchNum / 2)] ?? null;
                }
                if ($nextMatch) {
                    $match->next_match_id = $nextMatch->id;
                    $match->save();
                }
            }
        }

        // 3. Generate Grand Finals Matches (GF1 and GF2)
        $gf1 = TournamentMatch::create([
            'tournament_id' => $tournament->id,
            'bracket_type' => 'grand_final',
            'round' => $totalWinnersRounds + 1,
            'match_number' => 1,
            'home_participant_id' => null,
            'away_participant_id' => null,
            'winner_id' => null,
            'status' => MatchStatus::PENDING,
            'is_bye' => false,
            'next_match_id' => null,
            'next_match_slot' => null,
        ]);

        $gf2 = TournamentMatch::create([
            'tournament_id' => $tournament->id,
            'bracket_type' => 'grand_final',
            'round' => $totalWinnersRounds + 1,
            'match_number' => 2,
            'home_participant_id' => null,
            'away_participant_id' => null,
            'winner_id' => null,
            'status' => MatchStatus::PENDING,
            'is_bye' => false,
            'next_match_id' => null,
            'next_match_slot' => null,
        ]);

        // Link Winners Finals winner to Grand Finals home
        $winnersFinals = $winnersMatches[$totalWinnersRounds][1];
        $winnersFinals->next_match_id = $gf1->id;
        $winnersFinals->next_match_slot = 'home';
        $winnersFinals->save();

        // Link Winners Finals loser to Losers Bracket Finals slot 'away'
        $losersFinals = $losersMatches[$totalLosersRounds][1];
        $winnersFinals->losers_match_id = $losersFinals->id;
        $winnersFinals->losers_match_slot = 'away';
        $winnersFinals->save();

        // Link Losers Finals winner to Grand Finals away
        $losersFinals->next_match_id = $gf1->id;
        $losersFinals->next_match_slot = 'away';
        $losersFinals->save();

        // 4. Link other Winners Bracket matches to their Losers Bracket drop slots
        // Winners Round 1 losers drop to Losers Round 1
        $winnersR1Count = count($winnersMatches[1]);
        for ($matchNum = 1; $matchNum <= $winnersR1Count; $matchNum++) {
            $wMatch = $winnersMatches[1][$matchNum];
            $lMatchNum = ceil($matchNum / 2);
            $lMatch = $losersMatches[1][$lMatchNum] ?? null;
            if ($lMatch) {
                $wMatch->losers_match_id = $lMatch->id;
                $wMatch->losers_match_slot = ($matchNum % 2 !== 0) ? 'home' : 'away';
                $wMatch->save();
            }
        }

        // Winners Round r (r >= 2) losers drop to Losers Round 2r-2
        for ($r = 2; $r < $totalWinnersRounds; $r++) {
            $winnersCount = count($winnersMatches[$r]);
            $lRound = 2 * $r - 2;
            for ($matchNum = 1; $matchNum <= $winnersCount; $matchNum++) {
                $wMatch = $winnersMatches[$r][$matchNum];
                $lMatch = $losersMatches[$lRound][$matchNum] ?? null;
                if ($lMatch) {
                    $wMatch->losers_match_id = $lMatch->id;
                    $wMatch->losers_match_slot = 'away'; // Dropping loser always occupies away slot (previous losers round winner is home)
                    $wMatch->save();
                }
            }
        }

        // 5. Populate Winners Round 1 matches and propagate Byes
        $round1Matches = $winnersMatches[1];
        foreach ($round1Matches as $matchNum => $match) {
            $homeSeed = $seedingOrder[($matchNum * 2) - 2];
            $awaySeed = $seedingOrder[($matchNum * 2) - 1];

            $homeParticipant = $participantsBySeed->get($homeSeed);
            $awayParticipant = $participantsBySeed->get($awaySeed);

            if ($homeParticipant && $awayParticipant) {
                $match->home_participant_id = $homeParticipant->id;
                $match->away_participant_id = $awayParticipant->id;
                $match->status = MatchStatus::READY;
                $match->save();
            } elseif ($homeParticipant) {
                $match->home_participant_id = $homeParticipant->id;
                $match->winner_id = $homeParticipant->id;
                $match->is_bye = true;
                $match->status = MatchStatus::COMPLETED;
                $match->save();

                $this->propagateWinner($match, $homeParticipant->id, $winnersMatches);
            } elseif ($awayParticipant) {
                $match->away_participant_id = $awayParticipant->id;
                $match->winner_id = $awayParticipant->id;
                $match->is_bye = true;
                $match->status = MatchStatus::COMPLETED;
                $match->save();

                $this->propagateWinner($match, $awayParticipant->id, $winnersMatches);
            }
        }
    }

    /**
     * Recursively propagates a winner to their next match slot if a bye is resolved.
     */
    private function propagateWinner(TournamentMatch $completedMatch, string $winnerId, array $matchesByRound): void
    {
        $nextMatchId = $completedMatch->next_match_id;
        if (!$nextMatchId) {
            return;
        }

        $nextMatch = TournamentMatch::find($nextMatchId);

        if ($nextMatch) {
            $slot = $completedMatch->next_match_slot ?: (($completedMatch->match_number % 2 !== 0) ? 'home' : 'away');
            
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

            if ($nextMatch->status === MatchStatus::COMPLETED) {
                $this->propagateWinner($nextMatch, $nextMatch->winner_id, $matchesByRound);
            }
        }
    }
}
