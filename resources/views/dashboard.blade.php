@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')

{{-- Page header --}}
<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;margin-bottom:2rem;flex-wrap:wrap;">
    <div>
        <h1>Tournament Control Hub</h1>
        <p style="margin-top:.25rem;font-size:.875rem;">Manage all your bracket structures in one place.</p>
    </div>
    <a href="{{ route('tournaments.create') }}" class="btn btn-primary" style="flex-shrink:0;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        New tournament
    </a>
</div>

@if ($tournaments->isEmpty())
    {{-- Empty state --}}
    <div class="card" style="padding:4rem 2rem;text-align:center;max-width:480px;margin:0 auto;">
        <div style="width:44px;height:44px;background:var(--c-surface-2);border:1px solid var(--c-border);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;margin:0 auto 1.25rem;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--c-text-3)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <h3 style="margin-bottom:.5rem;">No tournaments yet</h3>
        <p style="font-size:.875rem;margin-bottom:1.5rem;">Create your first tournament and generate a balanced bracket in seconds.</p>
        <a href="{{ route('tournaments.create') }}" class="btn btn-primary">Create tournament</a>
    </div>

@else
    {{-- Grid --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1rem;">
        @foreach ($tournaments as $tournament)
            @php
                $regCount  = $tournament->participants()->count();
                $pct       = $tournament->participant_count > 0
                    ? min(100, round($regCount / $tournament->participant_count * 100))
                    : 0;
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
            <a href="{{ route('tournaments.show', $tournament->id) }}"
               class="card"
               style="padding:1.25rem;display:flex;flex-direction:column;gap:1rem;transition:border-color .15s;text-decoration:none;"
               onmouseover="this.style.borderColor='var(--c-border-2)'"
               onmouseout="this.style.borderColor='var(--c-border)'">

                {{-- Title row --}}
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;">
                    <span style="font-size:.9375rem;font-weight:600;color:var(--c-text);line-height:1.3;">{{ $tournament->name }}</span>
                    <span class="badge {{ $badgeClass }}" style="flex-shrink:0;">
                        <span class="badge-dot"></span>
                        {{ $statusLabel }}
                    </span>
                </div>

                {{-- Meta --}}
                <div style="display:flex;gap:1.25rem;">
                    <div>
                        <p style="font-size:.6875rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--c-text-3);margin-bottom:.2rem;">Format</p>
                        <p style="font-size:.8125rem;color:var(--c-text-2);">{{ str_replace('_', ' ', Str::title($tournament->format->value)) }}</p>
                    </div>
                    <div>
                        <p style="font-size:.6875rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--c-text-3);margin-bottom:.2rem;">Capacity</p>
                        <p style="font-size:.8125rem;color:var(--c-text-2);">{{ $tournament->participant_count }} players</p>
                    </div>
                </div>

                {{-- Progress --}}
                <div>
                    <div style="display:flex;justify-content:space-between;margin-bottom:.375rem;">
                        <span style="font-size:.75rem;color:var(--c-text-3);">Registered</span>
                        <span style="font-size:.75rem;color:var(--c-text-2);font-weight:500;">{{ $regCount }} / {{ $tournament->participant_count }}</span>
                    </div>
                    <div style="height:3px;background:var(--c-surface-2);border-radius:100px;overflow:hidden;">
                        <div style="height:100%;width:{{ $pct }}%;background:var(--c-violet);border-radius:100px;transition:width .4s;"></div>
                    </div>
                </div>

                {{-- Footer --}}
                <div style="display:flex;justify-content:space-between;align-items:center;padding-top:.75rem;border-top:1px solid var(--c-border);">
                    <span style="font-size:.75rem;color:var(--c-text-3);">{{ $tournament->created_at->diffForHumans() }}</span>
                    <span style="font-size:.75rem;color:var(--c-violet);font-weight:500;">View →</span>
                </div>
            </a>
        @endforeach
    </div>
@endif

@endsection
