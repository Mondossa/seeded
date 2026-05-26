<?php

namespace App\Domain\Services;

use App\Models\Participant;

final class MatchSimulator
{
    /**
     * Simulates a match between two participants and returns the final scores, winner ID, and play-by-play commentary.
     *
     * @return array{
     *     home_score: int,
     *     away_score: int,
     *     winner_id: string,
     *     log: array<array{minute: string, event: string, type: string}>
     * }
     */
    public function simulate(Participant $home, Participant $away): array
    {
        $homeRating = $home->skill_rating ?? 50;
        $awayRating = $away->skill_rating ?? 50;

        $log = [];
        $homeScore = 0;
        $awayScore = 0;

        // Kickoff
        $log[] = [
            'minute' => '0\'',
            'event' => "Kick-off! The match between {$home->name} (Rating: {$homeRating}) and {$away->name} (Rating: {$awayRating}) has started.",
            'type' => 'info'
        ];

        // We will simulate 10 key events during the 90 minutes
        $intervals = [8, 18, 27, 36, 45, 54, 63, 72, 81, 90];

        foreach ($intervals as $minute) {
            $chance = rand(1, 100);
            
            if ($chance <= 15) {
                // Muted/Foul event
                $fouler = rand(1, 2) === 1 ? $home : $away;
                $fouled = $fouler->id === $home->id ? $away : $home;
                $card = rand(1, 100) > 80 ? 'Yellow Card' : 'Foul';
                
                $log[] = [
                    'minute' => "{$minute}'",
                    'event' => $card === 'Yellow Card' 
                        ? "🟨 Hard tackle from {$fouler->name}! The referee shows a yellow card." 
                        : "⚠️ Minor foul by {$fouler->name} on {$fouled->name}. Free kick awarded.",
                    'type' => 'foul'
                ];
            } elseif ($chance <= 55) {
                // Goal attempt
                $attacker = rand(1, $homeRating + $awayRating) <= $homeRating ? $home : $away;
                $defender = $attacker->id === $home->id ? $away : $home;
                
                // Success probability depends on attacker rating compared to defender
                $attackerRating = $attacker->id === $home->id ? $homeRating : $awayRating;
                $defenderRating = $attacker->id === $home->id ? $awayRating : $homeRating;
                
                $successChance = 38 + ($attackerRating - $defenderRating) * 0.45;
                
                if (rand(1, 100) <= $successChance) {
                    // GOAL!
                    if ($attacker->id === $home->id) {
                        $homeScore++;
                    } else {
                        $awayScore++;
                    }
                    
                    $goalTypes = [
                        "stunning long-range volley into the top corner!",
                        "beautiful header from a pinpoint corner cross.",
                        "brilliant individual run and a calm finish past the keeper.",
                        "powerful tap-in after a defensive blunder.",
                        "perfectly executed counter-attack!"
                    ];
                    
                    $log[] = [
                        'minute' => "{$minute}'",
                        'event' => "⚽ GOAL! {$attacker->name} scores with a " . $goalTypes[array_rand($goalTypes)] . " Score: {$homeScore} - {$awayScore}.",
                        'type' => 'goal'
                    ];
                } else {
                    // Missed chance
                    $missTypes = [
                        "takes a shot, but it goes wide of the post.",
                        "attempts a header, but it hits the crossbar!",
                        "shoots! But the goalkeeper pulls off a spectacular diving save.",
                        "dribbles past the defender, but fires the shot high into the stands.",
                        "unleashes a shot, but it is blocked by a diving defender."
                    ];
                    
                    $log[] = [
                        'minute' => "{$minute}'",
                        'event' => "❌ Chance for {$attacker->name}! They " . $missTypes[array_rand($missTypes)],
                        'type' => 'miss'
                    ];
                }
            }
            
            // Half time whistle
            if ($minute === 45) {
                $log[] = [
                    'minute' => 'HT',
                    'event' => "Halftime whistle. Teams head to the dressing rooms. Current Score: {$homeScore} - {$awayScore}.",
                    'type' => 'info'
                ];
            }
        }

        // Full time check
        $log[] = [
            'minute' => '90\'',
            'event' => "Full-time whistle! The regular 90 minutes end. Score: {$homeScore} - {$awayScore}.",
            'type' => 'info'
        ];

        // Resolve ties (draws are not allowed in single-elimination)
        $winnerId = null;
        if ($homeScore === $awayScore) {
            $log[] = [
                'minute' => '90\'',
                'event' => "Match is a draw! We proceed directly to a dramatic penalty shootout to decide the winner.",
                'type' => 'info'
            ];

            $penalties = $this->simulatePenaltyShootout($home, $away, $homeRating, $awayRating);
            $log = array_merge($log, $penalties['log']);
            $winnerId = $penalties['winner_id'];
            
            // Keep final score but record the shootout details in log
            // To make Eloquent record standard single-elimination result, we will give the shootout winner +1 goal in the official record.
            // Or we can record the scores as they were, but since the use case requires a non-equal score, we award a +1 to the winner's score to represent the shootout win.
            if ($winnerId === $home->id) {
                $homeScore++;
            } else {
                $awayScore++;
            }
        } else {
            $winnerId = $homeScore > $awayScore ? $home->id : $away->id;
        }

        $winnerName = $winnerId === $home->id ? $home->name : $away->name;
        $log[] = [
            'minute' => 'FT',
            'event' => "🏆 MATCH OVER! {$winnerName} wins the match and advances to the next round! Final Score: {$homeScore} - {$awayScore}.",
            'type' => 'victory'
        ];

        return [
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'winner_id'  => $winnerId,
            'log'        => $log
        ];
    }

    /**
     * Simulates a penalty shootout step-by-step.
     */
    private function simulatePenaltyShootout(Participant $home, Participant $away, int $homeRating, int $awayRating): array
    {
        $log = [];
        $homePens = 0;
        $awayPens = 0;
        
        $round = 1;
        
        // Base penalty success chance is 75% modified slightly by skill rating
        $homeSuccessProb = 75 + ($homeRating - 50) * 0.1;
        $awaySuccessProb = 75 + ($awayRating - 50) * 0.1;

        // Standard best-of-5 rounds
        while ($round <= 5 || ($homePens === $awayPens)) {
            // Sudden death notice
            if ($round === 6) {
                $log[] = [
                    'minute' => 'Pens',
                    'event' => "Sudden death! The shootout continues round-by-round until one team scores and the other misses.",
                    'type' => 'info'
                ];
            }

            // Home penalty
            $homeScored = rand(1, 100) <= $homeSuccessProb;
            if ($homeScored) {
                $homePens++;
                $log[] = [
                    'minute' => "Pen {$round}",
                    'event' => "🟢 {$home->name} scores! (Shootout: {$homePens} - {$awayPens})",
                    'type' => 'shootout'
                ];
            } else {
                $log[] = [
                    'minute' => "Pen {$round}",
                    'event' => "🔴 {$home->name} misses! Saved by the keeper or hit the post. (Shootout: {$homePens} - {$awayPens})",
                    'type' => 'shootout'
                ];
            }

            // Early win check (if mathematically impossible to catch up)
            if ($round <= 5) {
                $homeRemaining = 5 - $round;
                $awayRemaining = 5 - $round + 1; // away hasn't taken their round penalty yet
                
                if ($homePens > $awayPens + $awayRemaining) {
                    // Home wins early
                    break;
                }
                if ($awayPens > $homePens + $homeRemaining) {
                    // Away wins early
                    break;
                }
            }

            // Away penalty
            $awayScored = rand(1, 100) <= $awaySuccessProb;
            if ($awayScored) {
                $awayPens++;
                $log[] = [
                    'minute' => "Pen {$round}",
                    'event' => "🟢 {$away->name} scores! (Shootout: {$homePens} - {$awayPens})",
                    'type' => 'shootout'
                ];
            } else {
                $log[] = [
                    'minute' => "Pen {$round}",
                    'event' => "🔴 {$away->name} misses! Shot goes wide. (Shootout: {$homePens} - {$awayPens})",
                    'type' => 'shootout'
                ];
            }

            // Check if one team won after matching penalty rounds
            if ($round <= 5) {
                $homeRemaining = 5 - $round;
                $awayRemaining = 5 - $round;
                
                if ($homePens > $awayPens + $awayRemaining) {
                    break;
                }
                if ($awayPens > $homePens + $homeRemaining) {
                    break;
                }
            }

            $round++;
        }

        $winnerId = $homePens > $awayPens ? $home->id : $away->id;
        $winnerName = $winnerId === $home->id ? $home->name : $away->name;

        $log[] = [
            'minute' => 'Pens',
            'event' => "Shootout complete! {$winnerName} wins the penalty shootout {$homePens} - {$awayPens}.",
            'type' => 'info'
        ];

        return [
            'winner_id' => $winnerId,
            'log'       => $log
        ];
    }
}
