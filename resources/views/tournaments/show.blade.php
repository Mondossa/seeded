@extends('layouts.app')
@section('title', $tournament->name)

@section('content')
@php
    $readyCount = $tournament->matches->filter(fn($m) => $m->status === \App\Enums\MatchStatus::READY && !$m->is_bye)->count();
    $canSimulateAll = $readyCount > 0 && Auth::check() && Auth::user()->id === $tournament->user_id;
@endphp

{{-- Back link & Title section --}}
<div style="margin-bottom: 2rem;">
    <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm" style="margin-bottom:1rem;padding-left:0;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Dashboard
    </a>

    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1.5rem;flex-wrap:wrap;">
        <div>
            <h1>{{ $tournament->name }}</h1>
            <p style="margin-top:.25rem;font-size:.875rem;">
                Format: <strong style="color:var(--c-text);">Single Elimination</strong> · 
                Capacity: <strong style="color:var(--c-text);">{{ $tournament->participant_count }} Players</strong>
            </p>
        </div>

        @php
            $statusVal = $tournament->status->value;
            $badgeClass = match($statusVal) {
                'draft'             => 'badge-default',
                'registration'      => 'badge-blue',
                'bracket_generated' => 'badge-violet',
                'in_progress'       => 'badge-amber',
                'completed'         => 'badge-green',
                default             => 'badge-default',
            };
            $statusLabel = match($statusVal) {
                'draft'             => 'Draft',
                'registration'      => 'Registration',
                'bracket_generated' => 'Bracket Ready',
                'in_progress'       => 'In Progress',
                'completed'         => 'Completed',
                default             => ucfirst($statusVal),
            };
        @endphp
        <span class="badge {{ $badgeClass }} btn-lg" style="font-size:.75rem;padding:.375rem .75rem;flex-shrink:0;">
            <span class="badge-dot" style="width:6px;height:6px;"></span>
            {{ $statusLabel }}
        </span>
    </div>
</div>

{{-- ================= STATE 1: DRAFT OR REGISTRATION ================= --}}
@if ($tournament->status->value === 'draft' || $tournament->status->value === 'registration')
    <div style="display:grid;grid-template-columns:1fr;gap:1.5rem;align-items:start;" class="grid-layout">
        <style>
            @media (min-width: 992px) {
                .grid-layout { grid-template-columns: 2fr 1fr !important; }
            }
        </style>

        {{-- Left: Participant List --}}
        <div style="display:flex;flex-direction:column;gap:1.25rem;">
            <div class="card" style="padding:1.5rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem;">
                    <h2 style="display:flex;align-items:center;gap:.5rem;font-size:1.125rem;">
                        <span>Registered Players</span>
                        <span style="font-size:.75rem;font-weight:400;color:var(--c-text-3);background:var(--c-surface-2);border:1px solid var(--c-border);padding:.15rem .5rem;border-radius:100px;">
                            {{ $tournament->participants->count() }} / {{ $tournament->participant_count }}
                        </span>
                    </h2>

                    {{-- Dynamic Bye Alert --}}
                    @if ($tournament->participants->count() > 1)
                        @php
                            $nextPower = 2;
                            while($nextPower < $tournament->participants->count()) { $nextPower <<= 1; }
                            $byes = $nextPower - $tournament->participants->count();
                        @endphp
                        @if ($byes > 0)
                            <span class="badge badge-amber" style="font-size:.75rem;padding:.25rem .625rem;">
                                Will generate {{ $byes }} BYE(s)
                            </span>
                        @else
                            <span class="badge badge-green" style="font-size:.75rem;padding:.25rem .625rem;">
                                Perfect Bracket (No Byes)
                            </span>
                        @endif
                    @endif
                </div>

                @if ($tournament->participants->isEmpty())
                    <div style="padding:3rem 1rem;text-align:center;color:var(--c-text-3);font-size:.875rem;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:.75rem;opacity:.5;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <p>No players registered yet. Use the sidebar to register players.</p>
                    </div>
                @else
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:.75rem;">
                        @foreach ($tournament->participants->sortBy('seed_position') as $participant)
                            <div class="card" style="padding:.75rem 1rem;background:var(--c-surface-2);display:flex;align-items:center;justify-content:space-between;gap:.75rem;">
                                <div style="display:flex;align-items:center;gap:.625rem;overflow:hidden;">
                                    <span style="width:20px;height:20px;background:var(--c-violet-dim);border:1px solid rgba(124,58,237,.2);color:#c4b5fd;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.6875rem;font-weight:600;flex-shrink:0;">
                                        {{ $participant->seed_position }}
                                    </span>
                                    <span style="font-weight:500;color:var(--c-text);font-size:.875rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $participant->name }}</span>
                                </div>
                                <div style="display:flex;align-items:center;gap:.375rem;flex-shrink:0;">
                                    <span class="badge badge-default" style="font-size:.625rem;padding:.125rem .375rem;border-color:var(--c-border);">★ {{ $participant->skill_rating ?? 50 }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Right: Sidebar (Register & Generate) --}}
        <div style="display:flex;flex-direction:column;gap:1.25rem;">
            {{-- Add Player Card --}}
            @if ($tournament->participants->count() < $tournament->participant_count)
                <div class="card" style="padding:1.5rem;">
                    <h3 style="margin-bottom:1rem;font-size:1rem;">Register Player</h3>
                    <form method="POST" action="{{ route('tournaments.participants.add', $tournament->id) }}" style="display:flex;flex-direction:column;gap:1rem;">
                        @csrf
                        <div class="field">
                            <label for="name" class="label">Player name(s)</label>
                            <input id="name" type="text" name="name" required placeholder="e.g. Sarah Connor, John Doe" class="input" list="playerSuggestions" autocomplete="off">
                            <span style="font-size:.6875rem;color:var(--c-text-3);margin-top:.2rem;">Tip: Enter multiple names separated by commas to add them all at once.</span>
                            <datalist id="playerSuggestions"></datalist>
                        </div>
                        <div class="field">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <label for="skill_rating" class="label">Skill Rating (1-99)</label>
                                <span id="skillRatingVal" style="font-size:.75rem;font-weight:600;color:var(--c-violet);">50</span>
                            </div>
                            <input id="skill_rating" type="range" name="skill_rating" min="1" max="99" value="50" class="input" style="padding:0;height:6px;background:var(--c-border);accent-color:var(--c-violet);border:none;" oninput="document.getElementById('skillRatingVal').innerText = this.value">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">
                            Add Participant
                        </button>
                    </form>
                </div>
            @else
                <div class="card" style="padding:1.25rem;border-color:rgba(16,185,129,.2);background:rgba(6,78,59,.04);display:flex;gap:.75rem;align-items:start;">
                    <span style="color:#10b981;font-size:1.125rem;line-height:1;">✓</span>
                    <div>
                        <h4 style="color:#6ee7b7;font-size:.875rem;margin-bottom:.25rem;">Capacity Met</h4>
                        <p style="font-size:.75rem;color:var(--c-text-2);">All {{ $tournament->participant_count }} participant slots are filled. You can now generate the bracket.</p>
                    </div>
                </div>
            @endif

            {{-- Generate Bracket Card --}}
            <div class="card" style="padding:1.5rem;">
                <h3 style="margin-bottom:.5rem;font-size:1rem;">Generate Bracket</h3>
                <p style="font-size:.75rem;color:var(--c-text-2);line-height:1.6;margin-bottom:1.25rem;">
                    Closing registration will seed players and generate the complete single-elimination tournament structure. This process is final.
                </p>

                @if ($tournament->participants->count() >= 2)
                    <form method="POST" action="{{ route('tournaments.bracket.generate', $tournament->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-block btn-lg" style="background:var(--c-violet);border-color:var(--c-violet);">
                            Generate Bracket
                        </button>
                    </form>
                @else
                    <button disabled class="btn btn-secondary btn-block" style="cursor:not-allowed;opacity:.5;">
                        Requires At Least 2 Players
                    </button>
                @endif
            </div>
        </div>
    </div>

{{-- ================= STATE 2: BRACKET GENERATED / ACTIVE / COMPLETED ================= --}}
@else
    {{-- Champion Showcase --}}
    @if ($tournament->status->value === 'completed')
        @php
            $finalMatch = $tournament->matches->where('bracket_type', 'grand_final')->where('next_match_id', null)->first()
                ?? $tournament->matches->where('next_match_id', null)->first();
            $winner = $finalMatch?->winner;
        @endphp
        @if ($winner)
            <div class="card" style="padding:2.5rem;text-align:center;background:rgba(245,158,11,.03);border-color:rgba(245,158,11,.15);margin-bottom:2rem;position:relative;">
                <span style="font-size:2.5rem;line-height:1;margin-bottom:1rem;display:block;">🏆</span>
                <h2 style="color:#fbbf24;font-size:1rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;margin-bottom:.5rem;">Tournament Champion</h2>
                <h1 style="font-size:2.25rem;font-weight:800;letter-spacing:-.03em;margin-bottom:.25rem;">{{ $winner->name }}</h1>
                <p style="font-size:.75rem;color:var(--c-text-3);font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Seed Position #{{ $winner->seed_position }}</p>
            </div>
        @endif
    @endif

    {{-- Interactive Tournament Bracket Container --}}
    <div class="card" style="padding:1.5rem;overflow:hidden;position:relative;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
            <div>
                <h2 style="font-size:1.125rem;">Tournament Bracket</h2>
                @if($readyCount > 0)
                    <p style="font-size:.75rem;color:var(--c-text-3);margin-top:.2rem;">{{ $readyCount }} match{{ $readyCount > 1 ? 'es' : '' }} ready to play</p>
                @endif
            </div>
            @if($canSimulateAll)
                <button type="button" class="btn" style="background:var(--c-violet-dim);border:1px solid rgba(124,58,237,.3);color:#c4b5fd;font-size:.8125rem;font-weight:600;gap:.375rem;"
                        onclick="openSimulateAllModal()">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    Simulate Entire Round
                </button>
            @endif
        </div>

        @if($tournament->format->value === 'double_elimination')
            @php
                $winnersMatches   = $tournament->matches->where('bracket_type', 'winners')->groupBy('round')->sortKeys();
                $losersMatches    = $tournament->matches->where('bracket_type', 'losers')->groupBy('round')->sortKeys();
                $grandFinalMatches = $tournament->matches->where('bracket_type', 'grand_final')->sortBy('match_number');
                $totalWinnersRounds = $winnersMatches->count();
                $totalLosersRounds  = $losersMatches->count();
            @endphp

            {{-- Tab Navigation --}}
            <div style="display:flex;gap:.5rem;margin-bottom:1.25rem;border-bottom:1px solid var(--c-border);padding-bottom:0;">
                <button id="tab-winners" onclick="switchBracketTab('winners')" class="bracket-tab active-tab"
                    style="padding:.5rem 1rem;font-size:.8125rem;font-weight:600;background:transparent;border:none;color:var(--c-violet);cursor:pointer;border-bottom:2px solid var(--c-violet);margin-bottom:-1px;transition:all .15s;">
                    🏆 Winners Bracket
                </button>
                <button id="tab-losers" onclick="switchBracketTab('losers')" class="bracket-tab"
                    style="padding:.5rem 1rem;font-size:.8125rem;font-weight:600;background:transparent;border:none;color:var(--c-text-3);cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px;transition:all .15s;">
                    💀 Losers Bracket
                </button>
                @if($grandFinalMatches->isNotEmpty())
                <button id="tab-grand-final" onclick="switchBracketTab('grand_final')" class="bracket-tab"
                    style="padding:.5rem 1rem;font-size:.8125rem;font-weight:600;background:transparent;border:none;color:var(--c-text-3);cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px;transition:all .15s;">
                    ⚡ Grand Finals
                </button>
                @endif
            </div>

            {{-- Winners Bracket Panel --}}
            <div id="panel-winners" class="bracket-panel">
                <div style="position:relative;overflow:visible;">
                    <div id="bracketScrollContainer" style="display:flex;flex-direction:row;gap:5rem;overflow-x:auto;padding:2rem 0;position:relative;min-width:100%;z-index:1;scrollbar-width:thin;">
                        <svg id="bracketSvg" style="position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:0;"></svg>
                        @foreach ($winnersMatches as $roundNum => $matches)
                            @php $roundHeight = 540; @endphp
                            <div style="display:flex;flex-direction:column;width:240px;flex-shrink:0;z-index:10;">
                                <div style="text-align:center;margin-bottom:1.5rem;">
                                    <span style="font-size:.6875rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--c-violet);">
                                        @if($roundNum == $totalWinnersRounds) Winners Finals
                                        @elseif($roundNum == $totalWinnersRounds - 1) Semifinals
                                        @else Round {{ $roundNum }}
                                        @endif
                                    </span>
                                    <span style="display:block;font-size:.6875rem;color:var(--c-text-3);margin-top:.15rem;">{{ $matches->count() }} {{ $matches->count() == 1 ? 'Match' : 'Matches' }}</span>
                                </div>
                                <div style="display:flex;flex-direction:column;justify-content:space-around;flex-grow:1;height:{{ $roundHeight }}px;padding:1rem 0;">
                                    @foreach ($matches->sortBy('match_number') as $match)
                                        @include('tournaments.partials.match-card', ['match' => $match])
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Losers Bracket Panel --}}
            <div id="panel-losers" class="bracket-panel" style="display:none;">
                <div style="position:relative;overflow:visible;">
                    <div id="losersBracketScrollContainer" style="display:flex;flex-direction:row;gap:4rem;overflow-x:auto;padding:2rem 0;position:relative;min-width:100%;z-index:1;scrollbar-width:thin;">
                        <svg id="losersBracketSvg" style="position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:0;"></svg>
                        @foreach ($losersMatches as $roundNum => $matches)
                            @php $roundHeight = 400; @endphp
                            <div style="display:flex;flex-direction:column;width:240px;flex-shrink:0;z-index:10;">
                                <div style="text-align:center;margin-bottom:1.5rem;">
                                    <span style="font-size:.6875rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#ef4444;">
                                        @if($roundNum == $totalLosersRounds) Losers Finals
                                        @else Losers R{{ $roundNum }}
                                        @endif
                                    </span>
                                    <span style="display:block;font-size:.6875rem;color:var(--c-text-3);margin-top:.15rem;">{{ $matches->count() }} {{ $matches->count() == 1 ? 'Match' : 'Matches' }}</span>
                                </div>
                                <div style="display:flex;flex-direction:column;justify-content:space-around;flex-grow:1;height:{{ $roundHeight }}px;padding:1rem 0;">
                                    @foreach ($matches->sortBy('match_number') as $match)
                                        @include('tournaments.partials.match-card', ['match' => $match])
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Grand Finals Panel --}}
            @if($grandFinalMatches->isNotEmpty())
            <div id="panel-grand_final" class="bracket-panel" style="display:none;">
                <div style="background:linear-gradient(135deg, rgba(124,58,237,.05) 0%, rgba(245,158,11,.03) 100%);border:1px solid rgba(124,58,237,.15);border-radius:var(--radius-lg);padding:2rem;margin-bottom:1rem;">
                    <p style="font-size:.75rem;font-weight:700;color:#a78bfa;text-transform:uppercase;letter-spacing:.1em;margin-bottom:1.5rem;">
                        ⚡ Grand Finals — Winners champion (home) vs Losers champion (away). If the Losers champion wins, a bracket reset (GF2) is played.
                    </p>
                    <div style="display:flex;gap:2rem;flex-wrap:wrap;">
                        @foreach ($grandFinalMatches as $match)
                            <div style="width:260px;flex-shrink:0;">
                                <div style="text-align:center;margin-bottom:1rem;">
                                    <span style="font-size:.75rem;font-weight:700;color:#fbbf24;text-transform:uppercase;letter-spacing:.08em;">
                                        @if($match->match_number === 1) Grand Final
                                        @else GF Reset (Bracket Reset)
                                        @endif
                                    </span>
                                </div>
                                @include('tournaments.partials.match-card', ['match' => $match])
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

        @else
            {{-- ── SINGLE ELIMINATION BRACKET ── --}}
            <div style="position:relative;overflow:visible;">
                <div id="bracketScrollContainer" style="display:flex;flex-direction:row;gap:5rem;overflow-x:auto;padding:2rem 0;position:relative;min-width:100%;z-index:1;scrollbar-width:thin;">
                    <svg id="bracketSvg" style="position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:0;"></svg>
                    @php
                        $matchesByRound = $tournament->matches->groupBy('round')->sortKeys();
                        $totalRounds = $matchesByRound->count();
                    @endphp
                    @foreach ($matchesByRound as $roundNum => $matches)
                        @php $roundHeight = 540; @endphp
                        <div style="display:flex;flex-direction:column;width:240px;flex-shrink:0;z-index:10;">
                            <div style="text-align:center;margin-bottom:1.5rem;">
                                <span style="font-size:.6875rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--c-violet);">
                                    @if($roundNum == $totalRounds) Championship
                                    @elseif($roundNum == $totalRounds - 1) Semifinals
                                    @else Round {{ $roundNum }}
                                    @endif
                                </span>
                                <span style="display:block;font-size:.6875rem;color:var(--c-text-3);margin-top:.15rem;">{{ $matches->count() }} {{ $matches->count() == 1 ? 'Match' : 'Matches' }}</span>
                            </div>
                            <div style="display:flex;flex-direction:column;justify-content:space-around;flex-grow:1;height:{{ $roundHeight }}px;padding:1rem 0;">
                                @foreach ($matches->sortBy('match_number') as $match)
                                    @include('tournaments.partials.match-card', ['match' => $match])
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif

{{-- ================= CSS STYLES FOR INTERACTIVE MATCH CARDS ================= --}}
<style>
    .match-card-interactive {
        position: relative;
        transition: all .15s;
    }
    .match-card-interactive:hover {
        border-color: var(--c-violet) !important;
        box-shadow: 0 0 12px rgba(124, 58, 237, 0.15);
    }
    .match-card-interactive::after {
        content: 'Record';
        position: absolute;
        right: .75rem;
        top: .35rem;
        font-size: .625rem;
        color: var(--c-violet);
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .02em;
        opacity: 0;
        transition: opacity .15s;
        pointer-events: none;
    }
    .match-card-interactive:hover::after {
        opacity: 1;
    }

    .match-card-interactive-log {
        position: relative;
        transition: all .15s;
    }
    .match-card-interactive-log:hover {
        border-color: var(--c-violet) !important;
        box-shadow: 0 0 12px rgba(124, 58, 237, 0.15);
    }
    .match-card-interactive-log::after {
        content: 'View Log';
        position: absolute;
        right: .75rem;
        top: .35rem;
        font-size: .625rem;
        color: var(--c-violet);
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .02em;
        opacity: 0;
        transition: opacity .15s;
        pointer-events: none;
    }
    .match-card-interactive-log:hover::after {
        opacity: 1;
    }
</style>

{{-- ================= MODAL: RECORD SCORE / SIMULATE ================= --}}
<div id="scoreModal" style="position:fixed;top:0;left:0;right:0;bottom:0;z-index:100;display:none;align-items:center;justify-content:center;padding:1.5rem;">
    {{-- Backdrop --}}
    <div onclick="closeScoreModal()" style="position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(9,9,11,.85);backdrop-filter:blur(3px);"></div>

    {{-- Content wrapper --}}
    <div class="card" style="width:100%;max-width:380px;position:relative;z-index:10;padding:1.5rem;display:flex;flex-direction:column;gap:1.25rem;background:var(--c-surface);">
        <div>
            <h3 style="font-size:1rem;margin-bottom:.25rem;">Match Actions</h3>
            <p style="font-size:.75rem;color:var(--c-text-3);">Submit final scores manually, or run a virtual play-by-play simulation.</p>
        </div>

        <form id="scoreForm" method="POST" action="" style="display:flex;flex-direction:column;gap:1rem;">
            @csrf
            
            {{-- Home Player --}}
            <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:var(--c-surface-2);border:1px solid var(--c-border);padding:.75rem;border-radius:var(--radius);">
                <span id="homeModalName" style="font-weight:600;font-size:.875rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--c-text);">Home</span>
                <input id="home_score" type="number" name="home_score" min="0" required placeholder="Score" class="input" style="width:72px;padding:.375rem;text-align:center;">
            </div>

            {{-- Away Player --}}
            <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:var(--c-surface-2);border:1px solid var(--c-border);padding:.75rem;border-radius:var(--radius);">
                <span id="awayModalName" style="font-weight:600;font-size:.875rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--c-text);">Away</span>
                <input id="away_score" type="number" name="away_score" min="0" required placeholder="Score" class="input" style="width:72px;padding:.375rem;text-align:center;">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-top:.25rem;">
                <button type="button" onclick="closeScoreModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Score</button>
            </div>
        </form>

        <form id="simulateForm" method="POST" action="" style="margin-top: .25rem; border-top: 1px solid var(--c-border); padding-top: 1rem;">
            @csrf
            <button type="submit" class="btn btn-secondary btn-block" style="border-color:rgba(124,58,237,.2);color:#c4b5fd;background:var(--c-violet-dim);transition:all .15s;">
                ⚡ Simulate Probabilistic Match
            </button>
        </form>
    </div>
</div>

{{-- ================= MODAL: SIMULATION LOG ================= --}}
<div id="simulationLogModal" style="position:fixed;top:0;left:0;right:0;bottom:0;z-index:100;display:none;align-items:center;justify-content:center;padding:1.5rem;">
    {{-- Backdrop --}}
    <div onclick="closeSimulationLogModal()" style="position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(9,9,11,.85);backdrop-filter:blur(3px);"></div>

    {{-- Content wrapper --}}
    <div class="card" style="width:100%;max-width:550px;position:relative;z-index:10;padding:1.5rem;display:flex;flex-direction:column;gap:1.25rem;background:var(--c-surface);">
        <div id="simulationLogContent">
            <div style="padding:2rem;text-align:center;color:var(--c-text-3);">
                Loading simulation timeline...
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;margin-top:.5rem;">
            <button type="button" onclick="closeSimulationLogModal()" class="btn btn-secondary">Close Log</button>
        </div>
    </div>
</div>

{{-- ================= MODAL: SIMULATE ENTIRE ROUND ================= --}}
<div id="simulateAllModal" style="position:fixed;top:0;left:0;right:0;bottom:0;z-index:100;display:none;align-items:center;justify-content:center;padding:1.5rem;">
    {{-- Backdrop --}}
    <div onclick="closeSimulateAllModal()" style="position:absolute;top:0;left:0;right:0;bottom:0;background:rgba(9,9,11,.85);backdrop-filter:blur(3px);"></div>

    {{-- Content wrapper --}}
    <div class="card" style="width:100%;max-width:480px;position:relative;z-index:10;padding:1.5rem;display:flex;flex-direction:column;gap:1.25rem;background:var(--c-surface);">
        <div>
            <h3 style="font-size:1.125rem;margin-bottom:.25rem;display:flex;align-items:center;gap:.5rem;">
                <span style="font-size:1.25rem;">⚡</span> Simulate Entire Round
            </h3>
            <p style="font-size:.75rem;color:var(--c-text-3);">Simulate all ready matches sequentially using the probabilistic engine without page reloads.</p>
        </div>

        @if($canSimulateAll)
            @php
                $readyMatchesList = $tournament->matches->filter(fn($m) => $m->status === \App\Enums\MatchStatus::READY && !$m->is_bye);
            @endphp
            
            {{-- Progress bar --}}
            <div id="sim-all-progress-container" style="display:none;background:#09090b;height:6px;border-radius:3px;overflow:hidden;border:1px solid rgba(255,255,255,0.02);margin-bottom:.25rem;">
                <div id="sim-all-progress-bar" style="background:linear-gradient(90deg, var(--c-violet) 0%, #a78bfa 100%);width:0%;height:100%;transition:width 0.2s ease;"></div>
            </div>

            <div id="sim-ready-list" style="display:flex;flex-direction:column;gap:.5rem;max-height:220px;overflow-y:auto;padding-right:.25rem;scrollbar-width:thin;">
                @foreach($readyMatchesList as $m)
                    @php
                        $homeN = $m->homeParticipant ? $m->homeParticipant->name : 'TBD';
                        $awayN = $m->awayParticipant ? $m->awayParticipant->name : 'TBD';
                    @endphp
                    <div data-sim-match-id="{{ $m->id }}" style="display:flex;align-items:center;justify-content:space-between;background:var(--c-surface-2);border:1px solid var(--c-border);padding:.625rem .875rem;border-radius:var(--radius);font-size:.8125rem;">
                        <span style="font-weight:500;color:var(--c-text-2);max-width:70%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            {{ $homeN }} <span style="color:var(--c-text-3);font-size:.6875rem;">vs</span> {{ $awayN }}
                        </span>
                        <span class="status-indicator" style="color:var(--c-text-3);font-size:.75rem;font-weight:600;display:flex;align-items:center;gap:6px;">
                            <span class="dot" style="width:6px;height:6px;background:var(--c-border-2);border-radius:50%;display:inline-block;transition:all 0.2s;"></span>
                            <span class="label-text">Pending</span>
                        </span>
                    </div>
                @endforeach
            </div>

            <div id="sim-all-success-msg" style="display:none;background:rgba(16,185,129,.05);border:1px solid rgba(16,185,129,.2);color:#6ee7b7;padding:.75rem;border-radius:var(--radius);font-size:.8125rem;text-align:center;font-weight:500;">
                🎉 All simulations complete! The bracket has been updated.
            </div>

            <div style="display:flex;justify-content:flex-end;gap:.75rem;margin-top:.25rem;" id="sim-all-actions">
                <button type="button" onclick="closeSimulateAllModal()" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="startSimulateAll()" class="btn btn-primary">⚡ Start Simulation</button>
            </div>
            
            <div style="display:none;justify-content:flex-end;margin-top:.25rem;" id="sim-all-done-actions">
                <button type="button" onclick="window.location.reload()" class="btn btn-primary" style="background:#10b981;border-color:#10b981;">View Updated Bracket</button>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    function openScoreModal(matchId, homeName, awayName) {
        const modal = document.getElementById('scoreModal');
        const form = document.getElementById('scoreForm');
        const simulateForm = document.getElementById('simulateForm');
        const homeNameSpan = document.getElementById('homeModalName');
        const awayNameSpan = document.getElementById('awayModalName');

        form.action = `/matches/${matchId}/result`;
        if (simulateForm) {
            simulateForm.action = `/matches/${matchId}/simulate`;
        }
        homeNameSpan.textContent = homeName;
        awayNameSpan.textContent = awayName;

        modal.style.display = 'flex';
        document.getElementById('home_score').focus();
    }

    function closeScoreModal() {
        document.getElementById('scoreModal').style.display = 'none';
    }

    function openSimulationLogModal(matchId) {
        const modal = document.getElementById('simulationLogModal');
        const content = document.getElementById('simulationLogContent');
        content.innerHTML = '<div style="padding:2rem;text-align:center;color:var(--c-text-3);">Loading simulation timeline...</div>';
        modal.style.display = 'flex';
        
        // HTMX ajax fetch to retrieve simulation-log view partial
        htmx.ajax('GET', `/matches/${matchId}/simulation-log`, {target: '#simulationLogContent'});
    }

    function closeSimulationLogModal() {
        document.getElementById('simulationLogModal').style.display = 'none';
    }

    // ─── Visual Bracket SVG Line Drawer ───
    function drawBracketConnectors(svgId, scrollContainerId) {
        const svg = document.getElementById(svgId);
        if (!svg) return;

        svg.innerHTML = '';
        const scrollContainer = document.getElementById(scrollContainerId);
        if (!scrollContainer) return;

        // Adjust SVG layout size to fill scrollable canvas bounds
        svg.setAttribute('width', scrollContainer.scrollWidth);
        svg.setAttribute('height', scrollContainer.scrollHeight);

        // Only match cards inside this scroll container
        const cards = scrollContainer.querySelectorAll('[data-match-id]');
        cards.forEach(card => {
            const nextId = card.getAttribute('data-next-match-id');
            if (!nextId) return;

            const nextCard = document.querySelector(`[data-match-id="${nextId}"]`);
            if (!nextCard) return;

            const rect1 = card.getBoundingClientRect();
            const rect2 = nextCard.getBoundingClientRect();

            // Source coordinate: middle right edge of match card
            const x1 = rect1.right - containerRect.left + scrollContainer.scrollLeft;
            const y1 = rect1.top - containerRect.top + scrollContainer.scrollTop + (rect1.height / 2);

            // Target coordinate: middle left edge of next match card
            const x2 = rect2.left - containerRect.left + scrollContainer.scrollLeft;
            const y2 = rect2.top - containerRect.top + scrollContainer.scrollTop + (rect2.height / 2);

            const x_mid = x1 + (x2 - x1) / 2;

            // Draw a neat stepped connector path
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', `M ${x1} ${y1} L ${x_mid} ${y1} L ${x_mid} ${y2} L ${x2} ${y2}`);
            path.setAttribute('fill', 'none');
            path.setAttribute('stroke', '#27272a'); // Matches var(--c-border) exactly
            path.setAttribute('stroke-width', '1.5');
            path.setAttribute('stroke-linejoin', 'round');

            svg.appendChild(path);
        });
    }

    function drawAllBracketLines() {
        drawBracketConnectors('bracketSvg', 'bracketScrollContainer');
        drawBracketConnectors('losersBracketSvg', 'losersBracketScrollContainer');
    }

    window.addEventListener('load', () => { setTimeout(drawAllBracketLines, 80); });
    window.addEventListener('resize', drawAllBracketLines);
    document.addEventListener('DOMContentLoaded', drawAllBracketLines);

    // ─── Double Elimination Tab Switcher ───
    function switchBracketTab(tab) {
        // Hide all panels
        document.querySelectorAll('.bracket-panel').forEach(p => p.style.display = 'none');

        // Reset all tabs
        document.querySelectorAll('.bracket-tab').forEach(btn => {
            btn.style.color = 'var(--c-text-3)';
            btn.style.borderBottomColor = 'transparent';
        });

        // Show active panel
        const panel = document.getElementById('panel-' + tab);
        if (panel) panel.style.display = '';

        // Highlight active tab
        const activeBtn = document.getElementById('tab-' + tab.replace('_', '-'));
        if (activeBtn) {
            activeBtn.style.color = tab === 'losers' ? '#f87171' : 'var(--c-violet)';
            activeBtn.style.borderBottomColor = tab === 'losers' ? '#ef4444' : 'var(--c-violet)';
        }

        // Redraw connectors for the newly-visible panel
        setTimeout(() => drawAllBracketLines(), 30);
    }

    // ─── LocalStorage Player Name Autocomplete ───
    document.addEventListener('DOMContentLoaded', () => {
        const nameInput = document.getElementById('name');
        const datalist = document.getElementById('playerSuggestions');
        if (!nameInput || !datalist) return;

        // Load unique names from LocalStorage
        let suggestions = JSON.parse(localStorage.getItem('seededa_player_suggestions') || '[]');

        function renderSuggestions() {
            datalist.innerHTML = '';
            // Render options in reverse order (newest first)
            [...suggestions].reverse().forEach(name => {
                const option = document.createElement('option');
                option.value = name;
                datalist.appendChild(option);
            });
        }
        renderSuggestions();

        // Listen for form submission to save names
        const form = nameInput.closest('form');
        if (form) {
            form.addEventListener('submit', () => {
                const val = nameInput.value;
                if (!val) return;
                
                // Parse out unique non-empty names
                const names = val.split(',').map(n => n.trim()).filter(n => n.length >= 2);
                names.forEach(name => {
                    if (!suggestions.includes(name)) {
                        suggestions.push(name);
                    }
                });
                
                // Limit to 50 items to keep LocalStorage lightweight
                if (suggestions.length > 50) {
                    suggestions = suggestions.slice(-50);
                }
                
                localStorage.setItem('seededa_player_suggestions', JSON.stringify(suggestions));
            });
        }
    });

    // ─── Live Round Simulation Modal & AJAX Engine ───
    let isSimulatingAll = false;

    function openSimulateAllModal() {
        if (isSimulatingAll) return;
        const modal = document.getElementById('simulateAllModal');
        if (modal) {
            modal.style.display = 'flex';
        }
    }

    function closeSimulateAllModal() {
        if (isSimulatingAll) return;
        const modal = document.getElementById('simulateAllModal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    async function startSimulateAll() {
        if (isSimulatingAll) return;
        isSimulatingAll = true;

        const startBtn = document.querySelector('#sim-all-actions button.btn-primary');
        const cancelBtn = document.querySelector('#sim-all-actions button.btn-secondary');
        if (startBtn) {
            startBtn.disabled = true;
            startBtn.textContent = 'Simulating...';
        }
        if (cancelBtn) {
            cancelBtn.disabled = true;
        }

        const progressContainer = document.getElementById('sim-all-progress-container');
        const progressBar = document.getElementById('sim-all-progress-bar');
        if (progressContainer) progressContainer.style.display = 'block';

        const matchDivs = document.querySelectorAll('#sim-ready-list [data-sim-match-id]');
        const total = matchDivs.length;
        let completed = 0;

        // Retrieve CSRF token
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = tokenMeta ? tokenMeta.getAttribute('content') : '';

        for (let i = 0; i < total; i++) {
            const div = matchDivs[i];
            const matchId = div.getAttribute('data-sim-match-id');
            const indicator = div.querySelector('.status-indicator');
            const dot = indicator.querySelector('.dot');
            const labelText = indicator.querySelector('.label-text');

            // Focus this match in view
            div.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

            // Active/loading state
            if (dot) {
                dot.style.background = 'var(--c-violet)';
                dot.style.boxShadow = '0 0 10px var(--c-violet)';
            }
            if (labelText) {
                labelText.textContent = '⚡ Simulating...';
                labelText.style.color = '#c4b5fd';
            }

            try {
                // Perform sequential AJAX match simulation POST
                const response = await fetch(`/matches/${matchId}/simulate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    const simLog = data.match ? data.match.simulation_log : [];
                    
                    let currentHome = 0;
                    let currentAway = 0;

                    // Step through each match event to simulate a live ticker
                    for (let entry of simLog) {
                        const scoreMatch = entry.event.match(/Score:\s*(\d+)\s*-\s*(\d+)/i);
                        if (scoreMatch) {
                            currentHome = parseInt(scoreMatch[1]);
                            currentAway = parseInt(scoreMatch[2]);
                        }

                        let statStr = `⏱ ${entry.minute}`;
                        if (entry.minute !== '0\'') {
                            statStr += ` (${currentHome}-${currentAway})`;
                        }

                        if (labelText) {
                            labelText.textContent = statStr;
                            labelText.style.color = 'var(--c-violet)';
                        }

                        // Delay per ticking event (150ms makes standard 10-event match simulate in ~1.5s)
                        await new Promise(r => setTimeout(r, 150));
                    }

                    const finalHome = data.match ? data.match.home_score : currentHome;
                    const finalAway = data.match ? data.match.away_score : currentAway;

                    if (dot) {
                        dot.style.background = '#10b981';
                        dot.style.boxShadow = '0 0 10px #10b981';
                    }
                    if (labelText) {
                        labelText.textContent = `✓ Done (${finalHome}-${finalAway})`;
                        labelText.style.color = '#6ee7b7';
                    }
                } else {
                    if (dot) {
                        dot.style.background = '#ef4444';
                        dot.style.boxShadow = '0 0 10px #ef4444';
                    }
                    if (labelText) {
                        labelText.textContent = '❌ Failed';
                        labelText.style.color = '#fca5a5';
                    }
                }
            } catch (err) {
                if (dot) {
                    dot.style.background = '#ef4444';
                    dot.style.boxShadow = '0 0 10px #ef4444';
                }
                if (labelText) {
                    labelText.textContent = '❌ Failed';
                    labelText.style.color = '#fca5a5';
                }
            }

            completed++;
            if (progressBar) {
                progressBar.style.width = `${(completed / total) * 100}%`;
            }
            
            // Short pause between matches
            await new Promise(resolve => setTimeout(resolve, 400));
        }

        isSimulatingAll = false;
        
        const actionsDiv = document.getElementById('sim-all-actions');
        const doneActionsDiv = document.getElementById('sim-all-done-actions');
        const successMsg = document.getElementById('sim-all-success-msg');

        if (actionsDiv) actionsDiv.style.display = 'none';
        if (successMsg) successMsg.style.display = 'block';
        if (doneActionsDiv) doneActionsDiv.style.display = 'flex';
    }
</script>
@endpush
@endsection
