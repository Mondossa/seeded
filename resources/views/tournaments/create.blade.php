@extends('layouts.app')
@section('title', 'New Tournament')

@section('content')
<div style="max-width:560px;margin:0 auto;">

    {{-- Back link --}}
    <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm" style="margin-bottom:1.5rem;padding-left:0;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Dashboard
    </a>

    {{-- Header --}}
    <div style="margin-bottom:2rem;">
        <h1>New tournament</h1>
        <p style="margin-top:.25rem;font-size:.875rem;">Configure your bracket — byes are computed automatically for non-power-of-2 sizes.</p>
    </div>

    {{-- Form card --}}
    <div class="card" style="padding:1.75rem;">
        <form method="POST" action="{{ route('tournaments.store') }}" style="display:flex;flex-direction:column;gap:1.5rem;">
            @csrf

            {{-- Name --}}
            <div class="field">
                <label for="name" class="label">Tournament name</label>
                <input id="name" type="text" name="name"
                       value="{{ old('name') }}"
                       required placeholder="e.g. Summer Open 2026"
                       class="input @error('name') has-error @enderror">
                @error('name') <span class="error-msg">{{ $message }}</span> @enderror
            </div>

            {{-- Format --}}
            <div class="field">
                <label for="format" class="label">Format</label>
                <select id="format" name="format" required class="input">
                    <option value="single_elimination" selected>Single Elimination</option>
                    <option value="double_elimination" disabled>Double Elimination (coming soon)</option>
                </select>
                @error('format') <span class="error-msg">{{ $message }}</span> @enderror
            </div>

            {{-- Capacity --}}
            <div class="field">
                <label class="label">Participant capacity</label>

                {{-- Preset buttons --}}
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.75rem;" id="presetBtns">
                    @foreach([4, 8, 16, 32, 64] as $size)
                    <button type="button"
                            onclick="setCapacity({{ $size }})"
                            id="preset-{{ $size }}"
                            class="btn btn-secondary btn-sm"
                            style="min-width:48px;">
                        {{ $size }}
                    </button>
                    @endforeach
                </div>

                {{-- Custom input --}}
                <div style="display:flex;align-items:center;gap:.75rem;">
                    <input id="participant_count" type="number" name="participant_count"
                           value="{{ old('participant_count', 8) }}"
                           min="2" max="128" required
                           class="input @error('participant_count') has-error @enderror"
                           placeholder="Or enter a custom number (2–128)"
                           oninput="clearPresets()">
                </div>
                @error('participant_count') <span class="error-msg">{{ $message }}</span> @enderror
                <p style="font-size:.75rem;color:var(--c-text-3);margin-top:.375rem;">
                    Byes are added automatically for non-power-of-2 values.
                </p>
            </div>

            <hr class="divider" style="margin:0;">

            {{-- Submit --}}
            <button type="submit" class="btn btn-primary btn-block">
                Create tournament
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const presets = [4, 8, 16, 32, 64];

    function setCapacity(val) {
        document.getElementById('participant_count').value = val;
        presets.forEach(p => {
            const btn = document.getElementById('preset-' + p);
            if (p === val) {
                btn.style.background    = 'var(--c-violet-dim)';
                btn.style.borderColor   = 'rgba(124,58,237,.35)';
                btn.style.color         = '#c4b5fd';
            } else {
                btn.style.background    = '';
                btn.style.borderColor   = '';
                btn.style.color         = '';
            }
        });
    }

    function clearPresets() {
        presets.forEach(p => {
            const btn = document.getElementById('preset-' + p);
            btn.style.background  = '';
            btn.style.borderColor = '';
            btn.style.color       = '';
        });
    }

    // Highlight default preset on load
    setCapacity(parseInt(document.getElementById('participant_count').value) || 8);
</script>
@endpush
@endsection
