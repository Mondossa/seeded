@extends('layouts.app')
@section('title', 'Sign In')

@section('content')
<div style="min-height:60vh;display:flex;align-items:center;justify-content:center;padding:2rem 0;">
    <div style="width:100%;max-width:400px;">

        {{-- Header --}}
        <div style="text-align:center;margin-bottom:2rem;">
            <h1 style="font-size:1.5rem;margin-bottom:.375rem;">Welcome Back</h1>
            <p style="font-size:.875rem;">Sign in to your Seededa account</p>
        </div>

        {{-- Card --}}
        <div class="card" style="padding:1.75rem;">
            <form method="POST" action="{{ route('login') }}" style="display:flex;flex-direction:column;gap:1.25rem;">
                @csrf
                @honeypot

                {{-- Email --}}
                <div class="field">
                    <label for="email" class="label">Email address</label>
                    <input id="email" type="email" name="email"
                           value="{{ old('email') }}"
                           required autofocus autocomplete="username"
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
                           required autocomplete="current-password"
                           class="input @error('password') has-error @enderror"
                           placeholder="••••••••">
                    @error('password')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Remember --}}
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;user-select:none;">
                    <input type="checkbox" name="remember" id="remember"
                           style="width:15px;height:15px;accent-color:var(--c-violet);cursor:pointer;">
                    <span style="font-size:.8125rem;color:var(--c-text-2);">Keep me signed in</span>
                </label>

                {{-- Submit --}}
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:.25rem;">
                    Sign in
                </button>
            </form>
        </div>

        {{-- Footer --}}
        <p style="text-align:center;margin-top:1.25rem;font-size:.8125rem;color:var(--c-text-2);">
            Don't have an account?
            <a href="{{ route('register') }}" style="color:var(--c-violet);font-weight:500;">Create one</a>
        </p>
    </div>
</div>
@endsection
