@extends('layouts.app')
@section('title', 'Create Account')

@section('content')
<div style="min-height:60vh;display:flex;align-items:center;justify-content:center;padding:2rem 0;">
    <div style="width:100%;max-width:440px;">

        {{-- Header --}}
        <div style="text-align:center;margin-bottom:2rem;">
            <h1 style="font-size:1.5rem;margin-bottom:.375rem;">Create Account</h1>
            <p style="font-size:.875rem;">Free forever · No credit card required</p>
        </div>

        {{-- Card --}}
        <div class="card" style="padding:1.75rem;">
            <form method="POST" action="{{ route('register') }}" style="display:flex;flex-direction:column;gap:1.25rem;">
                @csrf
                @honeypot

                {{-- Name --}}
                <div class="field">
                    <label for="name" class="label">Full name</label>
                    <input id="name" type="text" name="name"
                           value="{{ old('name') }}"
                           required autofocus autocomplete="name"
                           class="input @error('name') has-error @enderror"
                           placeholder="Your name">
                    @error('name')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Email --}}
                <div class="field">
                    <label for="email" class="label">Email address</label>
                    <input id="email" type="email" name="email"
                           value="{{ old('email') }}"
                           required autocomplete="email"
                           class="input @error('email') has-error @enderror"
                           placeholder="you@example.com">
                    @error('email')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="field">
                    <label for="password" class="label">Password</label>
                    <input id="password" type="password" name="password"
                           required autocomplete="new-password"
                           class="input @error('password') has-error @enderror"
                           placeholder="Min. 8 chars, mixed case, number & symbol">
                    @error('password')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror

                    {{-- Requirements hint --}}
                    <div style="margin-top:.5rem;padding:.75rem;background:var(--c-surface-2);border:1px solid var(--c-border);border-radius:var(--radius);display:flex;flex-direction:column;gap:.375rem;">
                        <span style="font-size:.75rem;font-weight:600;color:var(--c-text-2);">Strict Password Requirements</span>
                        @foreach(['8+ characters','Upper & lowercase','Number and symbol','Not found in data leaks'] as $req)
                        <div style="display:flex;align-items:center;gap:.5rem;">
                            <span style="width:4px;height:4px;background:var(--c-text-3);border-radius:50%;flex-shrink:0;"></span>
                            <span style="font-size:.75rem;color:var(--c-text-3);">{{ $req }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Confirm Password --}}
                <div class="field">
                    <label for="password_confirmation" class="label">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation"
                           required autocomplete="new-password"
                           class="input"
                           placeholder="Repeat your password">
                </div>

                {{-- Submit --}}
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:.25rem;">
                    Create account
                </button>
            </form>
        </div>

        {{-- Footer --}}
        <p style="text-align:center;margin-top:1.25rem;font-size:.8125rem;color:var(--c-text-2);">
            Already have an account?
            <a href="{{ route('login') }}" style="color:var(--c-violet);font-weight:500;">Sign in</a>
        </p>
    </div>
</div>
@endsection
