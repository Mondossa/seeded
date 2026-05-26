@extends('layouts.app')
@section('title', 'Match Simulation Log')

@section('content')
<div style="margin-bottom: 2rem;">
    <a href="{{ route('tournaments.show', $match->tournament_id) }}" class="btn btn-ghost btn-sm" style="margin-bottom:1rem;padding-left:0;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Tournament Bracket
    </a>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto; padding: 2rem;">
    @include('tournaments.partials.simulation-log')
</div>
@endsection
