@extends('layouts.app')
@section('title', 'Seededa — Precision Bracket Seeding')

@section('content')
<div style="display: flex; flex-direction: column; gap: 6rem; position: relative;">

    {{-- Decorative subtle glow accents (Pure CSS, no heavy assets) --}}
    <div style="position: absolute; top: -100px; left: 50%; transform: translateX(-50%); width: 600px; height: 300px; background: radial-gradient(circle, rgba(124, 58, 237, 0.08) 0%, rgba(9, 9, 11, 0) 70%); pointer-events: none; z-index: 0;"></div>

    {{-- ── HERO SECTION ── --}}
    <section style="text-align: center; max-width: 800px; margin: 0 auto; padding-top: 3rem; z-index: 1; position: relative; display: flex; flex-direction: column; align-items: center; gap: 2rem;">
        
        {{-- Micro-badge with animation --}}
        <div class="glow-badge" style="display: inline-flex; align-items: center; gap: 0.5rem; background: var(--c-surface); border: 1px solid var(--c-border); padding: 0.35rem 0.875rem; border-radius: 100px; font-size: 0.8125rem; color: var(--c-text-2); transition: border-color 0.3s;">
            <span class="pulse-dot"></span>
            <span>Interactive Tournament Seeding & Simulation Arena Below</span>
        </div>

        <h1 style="font-size: clamp(2.5rem, 6vw, 4.25rem); font-weight: 800; letter-spacing: -0.04em; line-height: 1.1; color: var(--c-text);">
            Eliminate unfair brackets.<br>
            <span style="background: linear-gradient(135deg, #c4b5fd 0%, #7c3aed 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Seed with bit-reversal.</span>
        </h1>

        <p style="font-size: 1.125rem; color: var(--c-text-2); max-width: 580px; line-height: 1.7;">
            Seededa computes optimized single-elimination brackets using bit-reversal algorithms. Keep top competitors separated until the grand finals.
        </p>

        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; justify-content: center; margin-top: 0.5rem;">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg" style="box-shadow: 0 4px 20px rgba(124, 58, 237, 0.25);">
                    Go to Control Hub
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            @else
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg" style="box-shadow: 0 4px 20px rgba(124, 58, 237, 0.25);">
                    Start Seeding Now
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
                <a href="{{ route('login') }}" class="btn btn-secondary btn-lg">Sign In</a>
            @endauth
        </div>
    </section>

    {{-- ── NEW FEATURE: INTERACTIVE SANDBOX WIDGET ── --}}
    <section style="z-index: 1; position: relative;">
        <div class="card" style="padding: 2rem; background: var(--c-surface); border-color: var(--c-border); max-width: 960px; margin: 0 auto; overflow: hidden;">
            <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 2rem; text-align: center;">
                <span style="font-size: 0.6875rem; font-weight: 700; color: var(--c-violet); text-transform: uppercase; letter-spacing: 0.1em;">Feature Showcase</span>
                <h2 style="font-size: 1.625rem; font-weight: 700;">Live Seeding & Simulation Sandbox Arena</h2>
                <p style="font-size: 0.875rem; color: var(--c-text-2); max-width: 600px; margin: 0 auto;">
                    Experience how bit-reversal seeding matches players fairly and see our signature deterministic match simulation engine process play-by-play events in real-time.
                </p>
            </div>

            <div style="display: grid; grid-template-columns: 1fr; gap: 2rem;" class="sandbox-grid">
                <style>
                    @media (min-width: 900px) {
                        .sandbox-grid { grid-template-columns: 1fr 1.8fr !important; }
                    }
                    .sandbox-input {
                        transition: all 0.2s;
                    }
                    .sandbox-input:focus {
                        border-color: var(--c-violet) !important;
                        background: var(--c-surface-2) !important;
                    }
                    .sandbox-input-row {
                        display: flex;
                        gap: 0.5rem;
                        align-items: center;
                    }
                    .sandbox-card {
                        transition: transform 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
                        border: 1px solid var(--c-border);
                    }
                    .sandbox-card.match-active {
                        border-color: var(--c-violet) !important;
                        box-shadow: 0 0 10px rgba(124, 58, 237, 0.15);
                    }
                    .sandbox-card.match-simulating {
                        animation: border-pulse 1.5s infinite;
                        background: rgba(124, 58, 237, 0.03) !important;
                    }
                    .sandbox-card.match-completed {
                        border-color: rgba(16, 185, 129, 0.4) !important;
                    }
                    @keyframes border-pulse {
                        0% { border-color: var(--c-border); }
                        50% { border-color: var(--c-violet); }
                        100% { border-color: var(--c-border); }
                    }
                    .pulse-dot {
                        width: 6px;
                        height: 6px;
                        background-color: var(--c-violet);
                        border-radius: 50%;
                        display: inline-block;
                        animation: pulse 1.8s infinite ease-in-out;
                    }
                    @keyframes pulse {
                        0% { transform: scale(0.9); opacity: 0.6; }
                        50% { transform: scale(1.3); opacity: 1; box-shadow: 0 0 8px var(--c-violet); }
                        100% { transform: scale(0.9); opacity: 0.6; }
                    }
                    .glow-badge:hover {
                        border-color: var(--c-violet) !important;
                    }
                    .console-container {
                        font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
                        background: #0d0e12;
                        border: 1px solid var(--c-border);
                        border-radius: var(--radius);
                        padding: 1rem;
                        height: 160px;
                        overflow-y: auto;
                        color: #a78bfa;
                        font-size: 0.75rem;
                        display: flex;
                        flex-direction: column;
                        gap: 0.25rem;
                        position: relative;
                    }
                    .console-container::-webkit-scrollbar {
                        width: 4px;
                    }
                    .console-container::-webkit-scrollbar-track {
                        background: transparent;
                    }
                    .console-container::-webkit-scrollbar-thumb {
                        background: var(--c-border-2);
                        border-radius: 2px;
                    }
                    .console-line {
                        opacity: 0;
                        transform: translateY(4px);
                        animation: fade-in-line 0.25s forwards cubic-bezier(0.16, 1, 0.3, 1);
                        line-height: 1.4;
                    }
                    @keyframes fade-in-line {
                        to { opacity: 1; transform: translateY(0); }
                    }
                    .console-line.info { color: #8892b0; }
                    .console-line.action { color: #f3f4f6; }
                    .console-line.highlight { color: #fbbf24; }
                    .console-line.success { color: #34d399; }
                    .console-line.system { color: #c084fc; font-weight: bold; }
                    .sandbox-btn-sim {
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        border-radius: 50%;
                        width: 24px;
                        height: 24px;
                        background: var(--c-surface-2);
                        border: 1px solid var(--c-border);
                        color: var(--c-text-2);
                        transition: all 0.2s;
                    }
                    .sandbox-btn-sim:hover {
                        background: var(--c-violet);
                        border-color: var(--c-violet);
                        color: #fff;
                        transform: scale(1.1);
                    }
                    .sandbox-btn-sim:disabled {
                        opacity: 0.3;
                        cursor: not-allowed;
                        transform: none !important;
                    }
                    /* Winner overlay glowing effects */
                    .champion-crown {
                        animation: crown-float 2s infinite ease-in-out;
                    }
                    @keyframes crown-float {
                        0%, 100% { transform: translateY(0) scale(1); }
                        50% { transform: translateY(-4px) scale(1.05); }
                    }
                    .confetti-container {
                        position: absolute;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        pointer-events: none;
                        z-index: 10;
                        overflow: hidden;
                    }
                </style>

                {{-- Left: Inputs & Configuration Panel --}}
                <div style="display: flex; flex-direction: column; gap: 1rem; background: var(--c-surface-2); padding: 1.5rem; border-radius: var(--radius-lg); border: 1px solid var(--c-border);">
                    <div style="border-bottom: 1px solid var(--c-border); padding-bottom: 0.75rem; margin-bottom: 0.25rem;">
                        <h3 style="font-size: 0.9375rem; font-weight: 600; margin-bottom: 0.25rem;">Competitor Setup</h3>
                        <p style="font-size: 0.75rem; color: var(--c-text-3);">Customize seed ranks and simulate odds using Skill Rating (1-99).</p>
                    </div>
                    
                    {{-- Seed 1 --}}
                    <div class="field">
                        <label class="label" style="font-size: 0.75rem; display: flex; justify-content: space-between;">
                            <span>Seed #1 (Top Rank)</span>
                            <span style="color: var(--c-violet); font-size: 0.6875rem;" id="lbl-s1-rating">Skill: 92</span>
                        </label>
                        <div class="sandbox-input-row">
                            <input id="sand-p1" type="text" class="input sandbox-input" value="Apex Champion" style="padding: 0.45rem 0.75rem; font-size: 0.8125rem;">
                            <input id="sand-r1" type="range" min="1" max="99" value="92" oninput="updateSkillLabel(1, this.value)" style="width: 70px; accent-color: var(--c-violet);">
                        </div>
                    </div>
                    
                    {{-- Seed 2 --}}
                    <div class="field">
                        <label class="label" style="font-size: 0.75rem; display: flex; justify-content: space-between;">
                            <span>Seed #2</span>
                            <span style="color: var(--c-violet); font-size: 0.6875rem;" id="lbl-s2-rating">Skill: 84</span>
                        </label>
                        <div class="sandbox-input-row">
                            <input id="sand-p2" type="text" class="input sandbox-input" value="Titan Contender" style="padding: 0.45rem 0.75rem; font-size: 0.8125rem;">
                            <input id="sand-r2" type="range" min="1" max="99" value="84" oninput="updateSkillLabel(2, this.value)" style="width: 70px; accent-color: var(--c-violet);">
                        </div>
                    </div>
                    
                    {{-- Seed 3 --}}
                    <div class="field">
                        <label class="label" style="font-size: 0.75rem; display: flex; justify-content: space-between;">
                            <span>Seed #3</span>
                            <span style="color: var(--c-violet); font-size: 0.6875rem;" id="lbl-s3-rating">Skill: 76</span>
                        </label>
                        <div class="sandbox-input-row">
                            <input id="sand-p3" type="text" class="input sandbox-input" value="Vanguard Elite" style="padding: 0.45rem 0.75rem; font-size: 0.8125rem;">
                            <input id="sand-r3" type="range" min="1" max="99" value="76" oninput="updateSkillLabel(3, this.value)" style="width: 70px; accent-color: var(--c-violet);">
                        </div>
                    </div>
                    
                    {{-- Seed 4 --}}
                    <div class="field">
                        <label class="label" style="font-size: 0.75rem; display: flex; justify-content: space-between;">
                            <span>Seed #4</span>
                            <span style="color: var(--c-violet); font-size: 0.6875rem;" id="lbl-s4-rating">Skill: 65</span>
                        </label>
                        <div class="sandbox-input-row">
                            <input id="sand-p4" type="text" class="input sandbox-input" value="Rising Rookie" style="padding: 0.45rem 0.75rem; font-size: 0.8125rem;">
                            <input id="sand-r4" type="range" min="1" max="99" value="65" oninput="updateSkillLabel(4, this.value)" style="width: 70px; accent-color: var(--c-violet);">
                        </div>
                    </div>

                    <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                        <button type="button" class="btn btn-primary" onclick="initSandbox()" style="flex: 1; padding: 0.5rem;">
                            Seed Bracket
                        </button>
                        <button type="button" id="btn-quick-sim" class="btn btn-secondary" onclick="simulateAll()" style="flex: 1; padding: 0.5rem; display: none;">
                            ⚡ Simulate All
                        </button>
                    </div>
                </div>

                {{-- Right: Visual Bracket & Real-Time Terminal --}}
                <div style="display: flex; flex-direction: column; gap: 1.5rem; justify-content: space-between; position: relative;">
                    
                    {{-- Prompt state when not seeded --}}
                    <div id="sandboxHelp" style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; color: var(--c-text-3); font-size: 0.875rem; min-height: 240px; border: 1px dashed var(--c-border); border-radius: var(--radius-lg); padding: 2rem;">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" style="margin-bottom: 1rem; opacity: 0.35;"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        <p style="font-weight: 500; margin-bottom: 0.25rem; color: var(--c-text-2);">Bracket Simulation Arena</p>
                        <p style="font-size: 0.8125rem; max-width: 280px; line-height: 1.5;">Click "Seed Bracket" on the left to map these competitors based on bit-reversal.</p>
                    </div>

                    {{-- Dynamic Visual Tree (Initially Hidden) --}}
                    <div id="sandboxTree" style="display: none; grid-template-columns: 1.2fr 1fr; gap: 2rem; align-items: center; position: relative; min-height: 240px; padding: 0.5rem 0;">
                        
                        {{-- Round 1 Matches --}}
                        <div style="display: flex; flex-direction: column; gap: 1.5rem; justify-content: center;">
                            {{-- Match 1 --}}
                            <div id="card-m1" class="card sandbox-card" style="padding: 0.75rem 1rem; font-size: 0.75rem; display: flex; flex-direction: column; gap: 0.5rem; background: var(--c-surface-2); position: relative;">
                                <div style="display: flex; justify-content: space-between; align-items: center; color: var(--c-text-3); font-size: 0.625rem; font-weight: 700; border-bottom: 1px solid var(--c-border); padding-bottom: 0.25rem;">
                                    <span>MATCH #1 · ROUND 1</span>
                                    <span style="color: var(--c-violet); letter-spacing: 0.05em;" id="m1-status">READY</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="font-weight: 600;" id="tree-p1">Apex Champion</span>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span style="color: var(--c-text-3); font-size: 0.6875rem;">Seed 1</span>
                                        <span id="score-m1-home" style="font-family: monospace; font-weight: bold; font-size: 0.875rem; color: var(--c-text-3); width: 12px; text-align: center;">-</span>
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span id="tree-p4">Rising Rookie</span>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span style="color: var(--c-text-3); font-size: 0.6875rem;">Seed 4</span>
                                        <span id="score-m1-away" style="font-family: monospace; font-weight: bold; font-size: 0.875rem; color: var(--c-text-3); width: 12px; text-align: center;">-</span>
                                    </div>
                                </div>
                                {{-- Hover action button --}}
                                <div style="position: absolute; right: -12px; top: calc(50% - 12px); z-index: 10;">
                                    <button type="button" id="btn-sim-m1" class="sandbox-btn-sim" title="Simulate Match 1" onclick="simulateMatch(1)">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                    </button>
                                </div>
                            </div>

                            {{-- Match 2 --}}
                            <div id="card-m2" class="card sandbox-card" style="padding: 0.75rem 1rem; font-size: 0.75rem; display: flex; flex-direction: column; gap: 0.5rem; background: var(--c-surface-2); position: relative;">
                                <div style="display: flex; justify-content: space-between; align-items: center; color: var(--c-text-3); font-size: 0.625rem; font-weight: 700; border-bottom: 1px solid var(--c-border); padding-bottom: 0.25rem;">
                                    <span>MATCH #2 · ROUND 1</span>
                                    <span style="color: var(--c-violet); letter-spacing: 0.05em;" id="m2-status">READY</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span id="tree-p2">Titan Contender</span>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span style="color: var(--c-text-3); font-size: 0.6875rem;">Seed 2</span>
                                        <span id="score-m2-home" style="font-family: monospace; font-weight: bold; font-size: 0.875rem; color: var(--c-text-3); width: 12px; text-align: center;">-</span>
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span id="tree-p3">Vanguard Elite</span>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span style="color: var(--c-text-3); font-size: 0.6875rem;">Seed 3</span>
                                        <span id="score-m2-away" style="font-family: monospace; font-weight: bold; font-size: 0.875rem; color: var(--c-text-3); width: 12px; text-align: center;">-</span>
                                    </div>
                                </div>
                                {{-- Hover action button --}}
                                <div style="position: absolute; right: -12px; top: calc(50% - 12px); z-index: 10;">
                                    <button type="button" id="btn-sim-m2" class="sandbox-btn-sim" title="Simulate Match 2" onclick="simulateMatch(2)">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Championship Round --}}
                        <div style="display: flex; flex-direction: column; justify-content: center; height: 100%;">
                            <div id="card-m3" class="card sandbox-card" style="padding: 0.75rem 1rem; font-size: 0.75rem; display: flex; flex-direction: column; gap: 0.5rem; background: var(--c-surface-2); position: relative;">
                                <div id="confetti-holder" class="confetti-container"></div>
                                <div style="display: flex; justify-content: space-between; align-items: center; color: var(--c-text-3); font-size: 0.625rem; font-weight: 700; border-bottom: 1px solid var(--c-border); padding-bottom: 0.25rem;">
                                    <span>GRAND FINALS</span>
                                    <span style="color: var(--c-text-3); letter-spacing: 0.05em;" id="m3-status">PENDING</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span id="tree-m3-home" style="color: var(--c-text-3); font-style: italic;">Winner Match 1</span>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span id="score-m3-home" style="font-family: monospace; font-weight: bold; font-size: 0.875rem; color: var(--c-text-3); width: 12px; text-align: center;">-</span>
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span id="tree-m3-away" style="color: var(--c-text-3); font-style: italic;">Winner Match 2</span>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span id="score-m3-away" style="font-family: monospace; font-weight: bold; font-size: 0.875rem; color: var(--c-text-3); width: 12px; text-align: center;">-</span>
                                    </div>
                                </div>
                                {{-- Hover action button --}}
                                <div style="position: absolute; right: -12px; top: calc(50% - 12px); z-index: 10;">
                                    <button type="button" id="btn-sim-m3" class="sandbox-btn-sim" title="Simulate Finals" disabled onclick="simulateMatch(3)">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Live Simulation Logs Terminal --}}
                    <div id="sandboxConsole" style="display: none; flex-direction: column; gap: 0.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.75rem; font-weight: 600; color: var(--c-text-2); display: flex; align-items: center; gap: 0.375rem;">
                                <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #34d399;" id="terminal-pulse"></span>
                                Arena Simulation Logs
                            </span>
                            <span style="font-family: monospace; font-size: 0.6875rem; color: var(--c-text-3);">STDOUT</span>
                        </div>
                        <div class="console-container" id="terminal-content">
                            <!-- Streamed logs append here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ── FEATURE BENTO GRID ── --}}
    <section style="z-index: 1; position: relative; display: flex; flex-direction: column; gap: 2rem;">
        <div style="text-align: center; max-width: 500px; margin: 0 auto;">
            <h2 style="font-size: 1.75rem; margin-bottom: 0.5rem; font-weight: 700;">Hardened for Production</h2>
            <p style="font-size: 0.875rem; color: var(--c-text-2);">A modern tournament management architecture built from the ground up for speed and data integrity.</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
            {{-- Bento Card 1 --}}
            <div class="card" style="padding: 2rem; display: flex; flex-direction: column; gap: 1.25rem;">
                <div style="width: 40px; height: 40px; background: var(--c-violet-dim); border: 1px solid rgba(124,58,237,0.15); border-radius: var(--radius); display: flex; align-items: center; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#a78bfa" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20h.01M7 20h.01M12 20h.01M17 20h.01M22 20h.01M2 14h.01M22 14h.01M2 9h.01M22 9h.01M2 4h.01M7 4h.01M12 4h.01M17 4h.01M22 4h.01"/></svg>
                </div>
                <div>
                    <h3 style="margin-bottom: 0.5rem; font-size: 1.0625rem; font-weight: 600;">Mathematical Fairness</h3>
                    <p style="font-size: 0.875rem; line-height: 1.65; color: var(--c-text-2);">
                        Bit-reversal permutation correctly handles seeding distribution for sizes from 2 up to 128. Automatically balances byes to ensure optimized paths.
                    </p>
                </div>
            </div>

            {{-- Bento Card 2 --}}
            <div class="card" style="padding: 2rem; display: flex; flex-direction: column; gap: 1.25rem;">
                <div style="width: 40px; height: 40px; background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.15); border-radius: var(--radius); display: flex; align-items: center; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <div>
                    <h3 style="margin-bottom: 0.5rem; font-size: 1.0625rem; font-weight: 600;">Race-Condition Proof</h3>
                    <p style="font-size: 0.875rem; line-height: 1.65; color: var(--c-text-2);">
                        Utilizes database-level pessimistic locking (`sharedLock` and `lockForUpdate`) on match scores and winner advancement use cases.
                    </p>
                </div>
            </div>

            {{-- Bento Card 3 --}}
            <div class="card" style="padding: 2rem; display: flex; flex-direction: column; gap: 1.25rem;">
                <div style="width: 40px; height: 40px; background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.15); border-radius: var(--radius); display: flex; align-items: center; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f87171" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div>
                    <h3 style="margin-bottom: 0.5rem; font-size: 1.0625rem; font-weight: 600;">Hardened Auth Protocol</h3>
                    <p style="font-size: 0.875rem; line-height: 1.65; color: var(--c-text-2);">
                        Equipped with custom rate-limiting middleware, uncompromised HaveIBeenPwned credential leakage guards, and Spatie Honeypot silent bot traps.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ── CTA STRIP ── --}}
    @guest
    <section style="z-index: 1; position: relative;">
        <div class="card" style="padding: 3rem 2rem; text-align: center; background: linear-gradient(180deg, var(--c-surface) 0%, var(--c-surface-2) 100%); border-color: var(--c-border); display: flex; flex-direction: column; align-items: center; gap: 1rem;">
            <h2 style="font-size: 2rem; font-weight: 700; letter-spacing: -0.03em;">Create balanced brackets in seconds.</h2>
            <p style="font-size: 0.9375rem; color: var(--c-text-2); max-width: 480px; margin-bottom: 1rem;">
                Set up your tournament parameters, fill capacity size, and seed with absolute fairness.
            </p>
            <a href="{{ route('register') }}" class="btn btn-primary btn-lg" style="box-shadow: 0 4px 20px rgba(124, 58, 237, 0.25);">
                Get Started Securely
            </a>
        </div>
    </section>
    @endguest

</div>

@push('scripts')
<script>
    // Sandbox Arena State
    let players = {
        1: { name: '', rating: 92 },
        2: { name: '', rating: 84 },
        3: { name: '', rating: 76 },
        4: { name: '', rating: 65 }
    };

    let matches = {
        1: { id: 1, home: null, away: null, scoreHome: null, scoreAway: null, winner: null, status: 'ready' },
        2: { id: 2, home: null, away: null, scoreHome: null, scoreAway: null, winner: null, status: 'ready' },
        3: { id: 3, home: null, away: null, scoreHome: null, scoreAway: null, winner: null, status: 'pending' }
    };

    let isSimulatingAll = false;

    function updateSkillLabel(seed, val) {
        document.getElementById(`lbl-s${seed}-rating`).textContent = `Skill: ${val}`;
        players[seed].rating = parseInt(val, 10);
    }

    function writeToTerminal(text, type = 'info') {
        const terminal = document.getElementById('terminal-content');
        if (!terminal) return;

        const timestamp = new Date().toLocaleTimeString([], { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const line = document.createElement('div');
        line.className = `console-line ${type}`;
        
        let prefix = `[${timestamp}] `;
        if (type === 'system') prefix = `⚡ [SYSTEM] `;
        
        line.innerHTML = `<span style="color: var(--c-text-3); font-size: 0.6875rem;">${prefix}</span> ${text}`;
        terminal.appendChild(line);
        terminal.scrollTop = terminal.scrollHeight;
    }

    function initSandbox() {
        // Read current inputs
        players[1].name = document.getElementById('sand-p1').value.trim() || 'Apex Champion';
        players[2].name = document.getElementById('sand-p2').value.trim() || 'Titan Contender';
        players[3].name = document.getElementById('sand-p3').value.trim() || 'Vanguard Elite';
        players[4].name = document.getElementById('sand-p4').value.trim() || 'Rising Rookie';

        // Apply names to tree cards
        document.getElementById('tree-p1').textContent = players[1].name;
        document.getElementById('tree-p2').textContent = players[2].name;
        document.getElementById('tree-p3').textContent = players[3].name;
        document.getElementById('tree-p4').textContent = players[4].name;

        // Reset match configurations
        matches[1] = { id: 1, home: players[1], away: players[4], scoreHome: null, scoreAway: null, winner: null, status: 'ready' };
        matches[2] = { id: 2, home: players[2], away: players[3], scoreHome: null, scoreAway: null, winner: null, status: 'ready' };
        matches[3] = { id: 3, home: null, away: null, scoreHome: null, scoreAway: null, winner: null, status: 'pending' };

        // Reset scores UI
        document.getElementById('score-m1-home').textContent = '-';
        document.getElementById('score-m1-away').textContent = '-';
        document.getElementById('score-m2-home').textContent = '-';
        document.getElementById('score-m2-away').textContent = '-';
        document.getElementById('score-m3-home').textContent = '-';
        document.getElementById('score-m3-away').textContent = '-';

        document.getElementById('score-m1-home').style.color = 'var(--c-text-3)';
        document.getElementById('score-m1-away').style.color = 'var(--c-text-3)';
        document.getElementById('score-m2-home').style.color = 'var(--c-text-3)';
        document.getElementById('score-m2-away').style.color = 'var(--c-text-3)';
        document.getElementById('score-m3-home').style.color = 'var(--c-text-3)';
        document.getElementById('score-m3-away').style.color = 'var(--c-text-3)';

        // Reset status text
        document.getElementById('m1-status').textContent = 'READY';
        document.getElementById('m1-status').style.color = 'var(--c-violet)';
        document.getElementById('m2-status').textContent = 'READY';
        document.getElementById('m2-status').style.color = 'var(--c-violet)';
        document.getElementById('m3-status').textContent = 'PENDING';
        document.getElementById('m3-status').style.color = 'var(--c-text-3)';

        // Reset finals text
        document.getElementById('tree-m3-home').textContent = 'Winner Match 1';
        document.getElementById('tree-m3-home').style.color = 'var(--c-text-3)';
        document.getElementById('tree-m3-home').style.fontStyle = 'italic';
        document.getElementById('tree-m3-away').textContent = 'Winner Match 2';
        document.getElementById('tree-m3-away').style.color = 'var(--c-text-3)';
        document.getElementById('tree-m3-away').style.fontStyle = 'italic';

        // Reset button states
        document.getElementById('btn-sim-m1').disabled = false;
        document.getElementById('btn-sim-m2').disabled = false;
        document.getElementById('btn-sim-m3').disabled = true;

        // Remove card glows
        document.getElementById('card-m1').className = 'card sandbox-card match-active';
        document.getElementById('card-m2').className = 'card sandbox-card match-active';
        document.getElementById('card-m3').className = 'card sandbox-card';
        document.getElementById('confetti-holder').innerHTML = '';

        // Reveal tree & terminal
        document.getElementById('sandboxHelp').style.display = 'none';
        document.getElementById('sandboxTree').style.display = 'grid';
        document.getElementById('sandboxConsole').style.display = 'flex';
        document.getElementById('btn-quick-sim').style.display = 'inline-flex';

        // Clear terminal and print welcome header
        const terminal = document.getElementById('terminal-content');
        terminal.innerHTML = '';
        
        writeToTerminal('SYSTEM ONLINE: Precision Bit-Reversal Seeding Initialized.', 'system');
        writeToTerminal(`Determining seed matchups using bit-reversal algorithm:`, 'info');
        writeToTerminal(`• Seed #1 [${players[1].name}] vs Seed #4 [${players[4].name}] configured in Match #1`, 'info');
        writeToTerminal(`• Seed #2 [${players[2].name}] vs Seed #3 [${players[3].name}] configured in Match #2`, 'info');
        writeToTerminal('Ready for simulation. Click any play button to begin.', 'success');
    }

    function simulateMatch(matchId, callback = null) {
        const match = matches[matchId];
        if (!match || match.status !== 'ready') {
            if (callback) callback();
            return;
        }

        match.status = 'simulating';
        const card = document.getElementById(`card-m${matchId}`);
        card.className = 'card sandbox-card match-simulating';

        const btn = document.getElementById(`btn-sim-m${matchId}`);
        btn.disabled = true;

        const homeName = match.home.name;
        const awayName = match.away.name;
        const statusText = document.getElementById(`m${matchId}-status`);
        statusText.textContent = 'SIMULATING...';
        statusText.style.color = '#fbbf24';

        writeToTerminal(`Kicking off Match #${matchId}: ${homeName} (Home) vs ${awayName} (Away)...`, 'system');

        let tick = 0;
        let scoreHome = 0;
        let scoreAway = 0;

        const homeScoreEl = document.getElementById(`score-m${matchId}-home`);
        const awayScoreEl = document.getElementById(`score-m${matchId}-away`);
        
        homeScoreEl.textContent = '0';
        awayScoreEl.textContent = '0';
        homeScoreEl.style.color = 'var(--c-text)';
        awayScoreEl.style.color = 'var(--c-text)';

        // Commentary event pool
        const struggleEvents = [
            "Heavy action in the center field. Possession is highly contested.",
            "A lightning fast counterattack is deflected by a key defense block.",
            "Spectators roar as both competitors trade precise maneuvers.",
            "Tactical standoff. High precision defensive patterns hold tight.",
            "Skill parameters pushing limits. Concurrency locks holding true."
        ];

        const interval = setInterval(() => {
            tick++;
            
            if (tick === 1) {
                writeToTerminal(`00:00 - Match started! Both sides sizing up the play.`, 'action');
            } else if (tick === 2 || tick === 4) {
                // Random game narrative event
                const text = struggleEvents[Math.floor(Math.random() * struggleEvents.length)];
                writeToTerminal(`32:15 - ${text}`, 'info');
            } else if (tick === 3) {
                // High chance of score event based on skill differential
                const totalOdds = match.home.rating + match.away.rating;
                const roll = Math.random() * totalOdds;
                
                if (roll < match.home.rating) {
                    scoreHome++;
                    homeScoreEl.textContent = scoreHome;
                    writeToTerminal(`44:10 - GOAL! Beautiful conversion by ${homeName}!`, 'highlight');
                } else {
                    scoreAway++;
                    awayScoreEl.textContent = scoreAway;
                    writeToTerminal(`44:10 - GOAL! Quick striking score by ${awayName}!`, 'highlight');
                }
            } else if (tick === 5) {
                // Final score event
                clearInterval(interval);
                
                // Determine eventual winner using weighted simulation odds
                const totalOdds = match.home.rating + match.away.rating;
                const finalRoll = Math.random() * totalOdds;
                let winnerPlayer;
                
                if (finalRoll < match.home.rating) {
                    // Home wins
                    if (scoreHome <= scoreAway) {
                        scoreHome = scoreAway + 1;
                    }
                    winnerPlayer = match.home;
                } else {
                    // Away wins
                    if (scoreAway <= scoreHome) {
                        scoreAway = scoreHome + 1;
                    }
                    winnerPlayer = match.away;
                }

                match.scoreHome = scoreHome;
                match.scoreAway = scoreAway;
                match.winner = winnerPlayer;
                match.status = 'completed';

                homeScoreEl.textContent = scoreHome;
                awayScoreEl.textContent = scoreAway;

                card.className = 'card sandbox-card match-completed';
                statusText.textContent = 'COMPLETED';
                statusText.style.color = '#34d399';

                writeToTerminal(`90:00 - FULL TIME! Scoreline: ${homeName} ${scoreHome} - ${scoreAway} ${awayName}`, 'system');
                writeToTerminal(`🏆 ${winnerPlayer.name} wins and advances!`, 'success');

                // Propagate to next match
                advanceWinner(matchId, winnerPlayer);

                if (callback) {
                    callback();
                }
            }
        }, 500);
    }

    function advanceWinner(completedMatchId, winner) {
        if (completedMatchId === 1) {
            matches[3].home = winner;
            const el = document.getElementById('tree-m3-home');
            el.textContent = winner.name;
            el.style.color = 'var(--c-text)';
            el.style.fontStyle = 'normal';
            el.style.fontWeight = '600';
            writeToTerminal(`Finals slot updated with Match #1 Winner: ${winner.name}`, 'info');
        } else if (completedMatchId === 2) {
            matches[3].away = winner;
            const el = document.getElementById('tree-m3-away');
            el.textContent = winner.name;
            el.style.color = 'var(--c-text)';
            el.style.fontStyle = 'normal';
            el.style.fontWeight = '600';
            writeToTerminal(`Finals slot updated with Match #2 Winner: ${winner.name}`, 'info');
        }

        // Check if finals is ready to lock and load
        if (matches[3].home && matches[3].away && matches[3].status === 'pending') {
            matches[3].status = 'ready';
            document.getElementById('m3-status').textContent = 'READY';
            document.getElementById('m3-status').style.color = 'var(--c-violet)';
            document.getElementById('btn-sim-m3').disabled = false;
            document.getElementById('card-m3').className = 'card sandbox-card match-active';
            writeToTerminal('⚡ GRAND FINALS MATCH IS LOCK AND LOADED! Ready for simulation.', 'success');
        }

        // Special case: Championship complete!
        if (completedMatchId === 3) {
            triggerVictoryCelebration(winner);
        }
    }

    function triggerVictoryCelebration(winner) {
        writeToTerminal('**********************************************', 'system');
        writeToTerminal(`👑 ${winner.name} IS THE SANDBOX CHAMPION! 👑`, 'success');
        writeToTerminal('**********************************************', 'system');
        writeToTerminal('Deterministic seed resolution & simulation cycle successfully completed.', 'success');

        // Confetti burst animation (Pure CSS)
        const holder = document.getElementById('confetti-holder');
        holder.innerHTML = '';
        
        for (let i = 0; i < 40; i++) {
            const confetti = document.createElement('div');
            const size = Math.floor(Math.random() * 6) + 4;
            const color = ['#7c3aed', '#a78bfa', '#34d399', '#fcd34d', '#3b82f6'][Math.floor(Math.random() * 5)];
            
            confetti.style.position = 'absolute';
            confetti.style.width = `${size}px`;
            confetti.style.height = `${size}px`;
            confetti.style.background = color;
            confetti.style.left = `${Math.random() * 100}%`;
            confetti.style.top = `-10px`;
            confetti.style.borderRadius = '50%';
            confetti.style.opacity = Math.random();
            confetti.style.transform = `rotate(${Math.random() * 360}deg)`;
            confetti.style.animation = `confetti-fall ${Math.random() * 2 + 1.5}s infinite linear`;
            
            holder.appendChild(confetti);
        }

        // Dynamic keyframes injection for confetti fall if not already there
        if (!document.getElementById('confetti-keyframes')) {
            const style = document.createElement('style');
            style.id = 'confetti-keyframes';
            style.innerHTML = `
                @keyframes confetti-fall {
                    0% { top: -10px; transform: translateY(0) rotate(0deg); }
                    100% { top: 110%; transform: translateY(120px) rotate(360deg); }
                }
            `;
            document.head.appendChild(style);
        }
        
        // Add subtle crown indicator to winner
        const winnerCard = document.getElementById('card-m3');
        winnerCard.style.boxShadow = '0 0 20px rgba(251, 191, 36, 0.3)';
        winnerCard.style.borderColor = '#fbbf24';
    }

    function simulateAll() {
        if (isSimulatingAll) return;
        isSimulatingAll = true;
        document.getElementById('btn-quick-sim').disabled = true;

        writeToTerminal('⚡ STARTING FULL TOURNAMENT SIMULATION SEQUENCE...', 'system');

        function runStep() {
            if (matches[1].status === 'ready') {
                simulateMatch(1, () => {
                    setTimeout(runStep, 800);
                });
            } else if (matches[2].status === 'ready') {
                simulateMatch(2, () => {
                    setTimeout(runStep, 800);
                });
            } else if (matches[3].status === 'ready') {
                simulateMatch(3, () => {
                    isSimulatingAll = false;
                    document.getElementById('btn-quick-sim').disabled = false;
                });
            } else {
                isSimulatingAll = false;
                document.getElementById('btn-quick-sim').disabled = false;
            }
        }

        runStep();
    }
</script>
@endpush
@endsection
