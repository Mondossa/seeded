<?php

namespace App\Http\Controllers;

use App\Application\UseCases\RecordMatchResult;
use App\Http\Requests\RecordResultRequest;
use App\Models\TournamentMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    /**
     * Record the scores for a tournament match and advance the winner.
     */
    public function recordResult(
        string $matchId,
        RecordResultRequest $request,
        RecordMatchResult $recordMatchResult
    ): RedirectResponse {
        $match = TournamentMatch::findOrFail($matchId);

        // Check if user is authorized to record results for this match (via MatchPolicy)
        if ($request->user()->cannot('recordResult', $match)) {
            abort(403, 'Unauthorized.');
        }

        try {
            $recordMatchResult->execute(
                $matchId,
                (int) $request->home_score,
                (int) $request->away_score
            );

            return back()->with('success', 'Match result recorded successfully! Bracket advanced.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Run the match simulation and advance the winner.
     */
    public function simulate(
        string $matchId,
        Request $request,
        \App\Application\UseCases\SimulateMatch $simulateMatch
    ) {
        $match = TournamentMatch::findOrFail($matchId);

        // Check if user is authorized to simulate (uses same policy as recordResult)
        if ($request->user()->cannot('recordResult', $match)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Unauthorized.'], 403);
            }
            abort(403, 'Unauthorized.');
        }

        try {
            $simulateMatch->execute($matchId);

            if ($request->expectsJson() || $request->ajax()) {
                $match->refresh(); // Reload from database to grab new scores/log
                return response()->json([
                    'success' => true,
                    'message' => 'Match simulated successfully! Bracket advanced.',
                    'match' => [
                        'id' => $match->id,
                        'home_score' => $match->home_score,
                        'away_score' => $match->away_score,
                        'simulation_log' => $match->simulation_log,
                    ]
                ]);
            }

            return back()->with('success', 'Match simulated successfully! Bracket advanced.');
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage()
                ], 500);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Show the simulation log.
     */
    public function showSimulationLog(string $matchId, Request $request)
    {
        $match = TournamentMatch::with(['homeParticipant', 'awayParticipant'])->findOrFail($matchId);

        // Anyone can view the simulation log if they can view the match
        if ($request->user() && $request->user()->cannot('view', $match)) {
            abort(403, 'Unauthorized.');
        }

        if (!$match->simulation_log) {
            abort(404, 'No simulation log available for this match.');
        }

        if ($request->hasHeader('HX-Request')) {
            return view('tournaments.partials.simulation-log', compact('match'));
        }

        return view('tournaments.simulation-log', compact('match'));
    }
}
