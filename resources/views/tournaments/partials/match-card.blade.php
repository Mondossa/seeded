@php
    $isReady = $match->status->value === 'ready';
    $isCompleted = $match->status->value === 'completed';
    
    $homeName = $match->homeParticipant ? $match->homeParticipant->name : 'TBD';
    $awayName = $match->awayParticipant ? $match->awayParticipant->name : 'TBD';
    
    if ($match->is_bye) {
        $awayName = 'BYE';
    }

    $homeWinner = $isCompleted && $match->winner_id === $match->home_participant_id;
    $awayWinner = $isCompleted && $match->winner_id === $match->away_participant_id;
    
    // Check user authentication status and ownership to prevent server crashes
    $canRecord = $isReady && Auth::check() && (Auth::user()->id === $tournament->user_id);
@endphp

{{-- Match Card Wrapper --}}
<div style="padding:.5rem 0;">
    <div 
        data-match-id="{{ $match->id }}"
        data-next-match-id="{{ $match->next_match_id }}"
        @if($canRecord)
            onclick="openScoreModal('{{ $match->id }}', '{{ addslashes($homeName) }}', '{{ addslashes($awayName) }}')"
            class="card match-card-interactive"
            style="padding:.75rem 1rem;display:flex;flex-direction:column;gap:.5rem;cursor:pointer;background:var(--c-surface-2);border-color:var(--c-border);position:relative;transition:all .15s;"
        @elseif($isCompleted && $match->simulation_log)
            onclick="openSimulationLogModal('{{ $match->id }}')"
            class="card match-card-interactive-log"
            style="padding:.75rem 1rem;display:flex;flex-direction:column;gap:.5rem;cursor:pointer;background:var(--c-surface-2);border-color:var(--c-border);position:relative;transition:all .15s;"
        @else
            class="card"
            style="padding:.75rem 1rem;display:flex;flex-direction:column;gap:.5rem;background:var(--c-surface);border-color:var(--c-border);opacity:.9;position:relative;"
        @endif
    >
        {{-- Match Header line --}}
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:.6875rem;color:var(--c-text-3);font-weight:600;border-bottom:1px solid var(--c-border);padding-bottom:.375rem;margin-bottom:.25rem;">
            <span>
                @if($match->bracket_type === 'grand_final')
                    GF MATCH #{{ $match->match_number }}
                @elseif($match->bracket_type === 'losers')
                    LOSERS MATCH #{{ $match->match_number }}
                @else
                    MATCH #{{ $match->match_number }}
                @endif
            </span>
            <span style="text-transform:uppercase;font-size:.625rem;letter-spacing:.04em;">
                @if($match->status->value === 'pending')
                    Pending
                @elseif($match->status->value === 'ready')
                    <span style="color:#c4b5fd;">Ready</span>
                @elseif($match->status->value === 'completed')
                    @if($match->simulation_log)
                        <span style="color:#10b981;display:flex;align-items:center;gap:3px;">
                            Done <span style="font-size:.5625rem;background:var(--c-violet-dim);color:#c4b5fd;padding:1px 3px;border-radius:3px;border:1px solid rgba(124,58,237,.2);line-height:1;">⚡ Sim</span>
                        </span>
                    @else
                        <span style="color:#6ee7b7;">Done</span>
                    @endif
                @endif
            </span>
        </div>

        {{-- Participant 1 --}}
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:.8125rem;">
            <div style="display:flex;align-items:center;gap:.375rem;overflow:hidden;white-space:nowrap;">
                @if ($match->homeParticipant)
                    <span style="font-size:.6875rem;color:var(--c-text-3);font-weight:500;">#{{ $match->homeParticipant->seed_position }}</span>
                    <span style="font-weight:{{ $homeWinner ? '600' : '400' }};color:{{ $homeWinner ? 'var(--c-text)' : ($isCompleted ? 'var(--c-text-3)' : 'var(--c-text-2)') }};text-decoration:{{ $isCompleted && !$homeWinner ? 'line-through' : 'none' }};overflow:hidden;text-overflow:ellipsis;">
                        {{ $homeName }}
                    </span>
                @else
                    <span style="color:var(--c-text-3);font-style:italic;">TBD</span>
                @endif
            </div>
            <span style="font-weight:700;color:{{ $homeWinner ? 'var(--c-violet)' : 'var(--c-text-3)' }}">
                {{ $isCompleted ? ($match->is_bye ? '-' : $match->home_score) : '' }}
            </span>
        </div>

        {{-- Participant 2 --}}
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:.8125rem;">
            <div style="display:flex;align-items:center;gap:.375rem;overflow:hidden;white-space:nowrap;">
                @if ($match->awayParticipant || $match->is_bye)
                    @if($match->awayParticipant)
                        <span style="font-size:.6875rem;color:var(--c-text-3);font-weight:500;">#{{ $match->awayParticipant->seed_position }}</span>
                    @endif
                    <span style="font-weight:{{ $awayWinner ? '600' : '400' }};color:{{ $awayWinner ? 'var(--c-text)' : ($isCompleted ? 'var(--c-text-3)' : 'var(--c-text-2)') }};text-decoration:{{ $isCompleted && !$awayWinner ? 'line-through' : 'none' }};overflow:hidden;text-overflow:ellipsis;">
                        {{ $awayName }}
                    </span>
                @else
                    <span style="color:var(--c-text-3);font-style:italic;">TBD</span>
                @endif
            </div>
            <span style="font-weight:700;color:{{ $awayWinner ? 'var(--c-violet)' : 'var(--c-text-3)' }}">
                {{ $isCompleted ? ($match->is_bye ? '-' : $match->away_score) : '' }}
            </span>
        </div>
    </div>
</div>
