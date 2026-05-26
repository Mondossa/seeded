<?php

namespace App\Http\Controllers;

use App\Application\UseCases\GenerateBracket;
use App\Application\UseCases\SimulateMatch;
use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Http\Requests\CreateTournamentRequest;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Repositories\TournamentRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TournamentController extends Controller
{
    private TournamentRepositoryInterface $repository;

    public function __construct(TournamentRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Display a listing of the user's tournaments.
     */
    public function index(Request $request): View
    {
        // Fetch tournaments belonging to the authenticated user
        $tournaments = Tournament::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('dashboard', compact('tournaments'));
    }

    /**
     * Show the form for creating a new tournament.
     */
    public function create(): View
    {
        return view('tournaments.create');
    }

    /**
     * Store a newly created tournament in storage.
     */
    public function store(CreateTournamentRequest $request): RedirectResponse
    {
        $tournament = Tournament::create([
            'name'              => $request->name,
            'format'            => $request->format,
            'participant_count' => $request->participant_count,
            'status'            => TournamentStatus::DRAFT,
            'user_id'           => $request->user()->id,
            'version'           => 1,
        ]);

        return redirect()
            ->route('tournaments.show', $tournament->id)
            ->with('success', 'Tournament created successfully!');
    }

    /**
     * Display the specified tournament.
     */
    public function show(string $id, Request $request): View
    {
        $tournament = $this->repository->findById($id);

        if (! $tournament) {
            abort(404, 'Tournament not found.');
        }

        return view('tournaments.show', compact('tournament'));
    }

    public function addParticipant(string $id, Request $request): RedirectResponse
    {
        $tournament = Tournament::findOrFail($id);

        // Check if user is authorized to update this tournament
        if ($request->user()->cannot('update', $tournament)) {
            abort(403, 'Unauthorized.');
        }

        if (! $tournament->status->canRegister()) {
            return back()->with('error', 'Cannot register participants in the current status.');
        }

        $currentCount = $tournament->participants()->count();
        if ($currentCount >= $tournament->participant_count) {
            return back()->with('error', 'Tournament is already at maximum capacity.');
        }

        $namesInput = $request->input('name') ?? '';
        
        if (str_contains($namesInput, ',')) {
            $names = array_filter(array_map('trim', explode(',', $namesInput)));
        } else {
            $names = [trim($namesInput)];
        }

        $addedCount = 0;
        $skippedCount = 0;

        foreach ($names as $name) {
            if ($currentCount >= $tournament->participant_count) {
                $skippedCount++;
                continue;
            }

            if (strlen($name) < 2 || strlen($name) > 50) {
                $skippedCount++;
                continue;
            }

            // Automatically assign the next seed position (1-indexed)
            $nextSeed = $currentCount + 1;

            $tournament->participants()->create([
                'name'          => $name,
                'seed_position' => $nextSeed,
                'skill_rating'  => $request->input('skill_rating') ?? 50,
            ]);
            $currentCount++;
            $addedCount++;
        }

        if ($addedCount > 0) {
            // Transition from DRAFT to REGISTRATION when the first participant is added
            if ($tournament->status === TournamentStatus::DRAFT) {
                $tournament->status = TournamentStatus::REGISTRATION;
                $tournament->save();
            }
        }

        if ($addedCount === 0) {
            return back()->with('error', 'No valid participants could be registered (names must be between 2 and 50 characters).');
        }

        $msg = "Registered {$addedCount} participant(s) successfully!";
        if ($skippedCount > 0) {
            $msg .= " (Skipped {$skippedCount} due to capacity or invalid name length)";
        }

        return back()->with('success', $msg);
    }

    /**
     * Generate the tournament bracket.
     */
    public function generateBracket(string $id, Request $request, GenerateBracket $generateBracket): RedirectResponse
    {
        $tournament = Tournament::findOrFail($id);

        // Check authorization policy
        if ($request->user()->cannot('generateBracket', $tournament)) {
            abort(403, 'Unauthorized.');
        }

        try {
            $generateBracket->execute($tournament->id);
            return back()->with('success', 'Tournament bracket generated successfully! Let the matches begin!');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Simulate every READY match in the tournament sequentially.
     * Useful for fast-forwarding through an entire round in one click.
     */
    public function simulateAllReady(string $id, Request $request, SimulateMatch $simulateMatch): RedirectResponse
    {
        $tournament = Tournament::findOrFail($id);

        if ($request->user()->cannot('update', $tournament)) {
            abort(403, 'Unauthorized.');
        }

        $readyMatches = TournamentMatch::where('tournament_id', $tournament->id)
            ->where('status', MatchStatus::READY)
            ->where('is_bye', false)
            ->get();

        if ($readyMatches->isEmpty()) {
            return back()->with('error', 'No ready matches to simulate in this tournament.');
        }

        $simulated = 0;
        $errors = 0;

        foreach ($readyMatches as $match) {
            try {
                $simulateMatch->execute($match->id);
                $simulated++;
            } catch (\Exception) {
                $errors++;
            }
        }

        if ($errors > 0) {
            return back()->with('success', "Simulated {$simulated} match(es). {$errors} match(es) could not be simulated (already completed or missing participants).");
        }

        return back()->with('success', "⚡ Round complete! Simulated all {$simulated} ready match(es) and advanced winners.");
    }
}
