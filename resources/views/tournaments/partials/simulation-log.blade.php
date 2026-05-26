@php
    $homeName = $match->homeParticipant->name;
    $awayName = $match->awayParticipant->name;
    $homeRating = $match->homeParticipant->skill_rating ?? 50;
    $awayRating = $match->awayParticipant->skill_rating ?? 50;
@endphp

<div style="display:flex;flex-direction:column;gap:1rem;max-height:600px;overflow:visible;">
    {{-- Scoreboard Panel --}}
    <div style="background:linear-gradient(135deg, #111115 0%, #1e1e24 100%);border:1px solid rgba(124,58,237,.2);border-radius:var(--radius-lg);padding:1.25rem;box-shadow:0 8px 32px rgba(0,0,0,0.4);position:relative;overflow:hidden;">
        {{-- Pitch lines effect in background --}}
        <div style="position:absolute;top:0;left:0;right:0;bottom:0;opacity:0.03;pointer-events:none;background-image:radial-gradient(circle, #fff 10%, transparent 10.5%), linear-gradient(to right, #fff 1px, transparent 1px), linear-gradient(to bottom, #fff 1px, transparent 1px);background-size:20px 20px;"></div>
        
        {{-- Teams & Digital Live Score --}}
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative;z-index:2;gap:.5rem;">
            {{-- Home --}}
            <div style="flex:1;text-align:center;max-width:40%;">
                <h4 style="font-size:1rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--c-text);">{{ $homeName }}</h4>
                <span style="font-size:.6875rem;color:var(--c-violet);background:rgba(124,58,237,.1);padding:1px 6px;border-radius:100px;border:1px solid rgba(124,58,237,.2);font-weight:600;margin-top:.25rem;display:inline-block;">★ {{ $homeRating }}</span>
            </div>

            {{-- Digital Score display --}}
            <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;">
                <div style="font-family:monospace;font-size:2.5rem;font-weight:800;color:#fff;text-shadow:0 0 10px rgba(124,58,237,0.6);letter-spacing:2px;background:#09090b;padding:.25rem 1rem;border-radius:var(--radius);border:1px solid var(--c-border);line-height:1.2;display:flex;gap:4px;">
                    <span id="replay-home-score" style="transition:transform 0.2s ease;">0</span>
                    <span style="color:var(--c-text-3);font-weight:300;">:</span>
                    <span id="replay-away-score" style="transition:transform 0.2s ease;">0</span>
                </div>
                <div id="replay-match-status" style="font-size:.625rem;font-weight:700;color:#a1a1aa;text-transform:uppercase;margin-top:.375rem;letter-spacing:.1em;display:flex;align-items:center;gap:4px;">
                    <span style="width:5px;height:5px;background:#ef4444;border-radius:50%;display:inline-block;animation:pulse-red 1s infinite;" id="live-indicator"></span>
                    <span>READY</span>
                </div>
            </div>

            {{-- Away --}}
            <div style="flex:1;text-align:center;max-width:40%;">
                <h4 style="font-size:1rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--c-text);">{{ $awayName }}</h4>
                <span style="font-size:.6875rem;color:var(--c-violet);background:rgba(124,58,237,.1);padding:1px 6px;border-radius:100px;border:1px solid rgba(124,58,237,.2);font-weight:600;margin-top:.25rem;display:inline-block;">★ {{ $awayRating }}</span>
            </div>
        </div>

        {{-- Progress Bar --}}
        <div style="background:#09090b;height:4px;border-radius:2px;margin-top:1.25rem;position:relative;overflow:hidden;border:1px solid rgba(255,255,255,0.02);">
            <div id="replay-progress" style="background:linear-gradient(90deg, var(--c-violet) 0%, #a78bfa 100%);width:0%;height:100%;transition:width 0.3s ease;"></div>
        </div>
    </div>

    {{-- Simulation Control Panel --}}
    <div style="display:flex;align-items:center;justify-content:space-between;background:var(--c-surface-2);border:1px solid var(--c-border);padding:.5rem .75rem;border-radius:var(--radius);gap:1rem;">
        <div style="display:flex;align-items:center;gap:.5rem;">
            <button id="btn-play-pause" type="button" class="btn btn-primary btn-sm" style="min-width:70px;background:var(--c-violet);border-color:var(--c-violet);">
                ⏸ Pause
            </button>
            <button id="btn-replay" type="button" class="btn btn-secondary btn-sm" style="display:none;">
                🔄 Replay
            </button>
        </div>
        
        <div style="display:flex;align-items:center;gap:.375rem;">
            <span style="font-size:.6875rem;color:var(--c-text-3);font-weight:600;text-transform:uppercase;">Speed:</span>
            <button id="btn-speed-1" type="button" class="btn btn-secondary btn-sm speed-btn active" style="padding:.2rem .4rem;font-size:.6875rem;border-color:var(--c-violet);background:var(--c-violet-dim);color:#c4b5fd;">1x</button>
            <button id="btn-speed-2" type="button" class="btn btn-secondary btn-sm speed-btn" style="padding:.2rem .4rem;font-size:.6875rem;">2x</button>
            <button id="btn-speed-5" type="button" class="btn btn-secondary btn-sm speed-btn" style="padding:.2rem .4rem;font-size:.6875rem;">5x</button>
        </div>

        <button id="btn-skip" type="button" class="btn btn-secondary btn-sm" style="font-size:.75rem;">
            ⏭ Skip Replay
        </button>
    </div>

    {{-- Event Feed Container --}}
    <div id="timeline-reveal-container" style="display:flex;flex-direction:column;gap:0.75rem;height:280px;overflow-y:auto;padding-right:.5rem;scrollbar-width:thin;position:relative;">
        {{-- Injected dynamically --}}
    </div>
</div>

<style>
    @keyframes pulse-red {
        0% { transform: scale(0.95); opacity: 0.5; }
        50% { transform: scale(1.2); opacity: 1; }
        100% { transform: scale(0.95); opacity: 0.5; }
    }
    @keyframes goal-flash {
        0% { box-shadow: 0 0 0px rgba(16, 185, 129, 0); }
        50% { box-shadow: 0 0 20px rgba(16, 185, 129, 0.4); background: rgba(16, 185, 129, 0.08); }
        100% { box-shadow: 0 0 0px rgba(16, 185, 129, 0); }
    }
    .feed-item {
        display:flex;
        gap:.75rem;
        padding:.75rem;
        border-radius:var(--radius);
        align-items:start;
        opacity:0;
        transform:translateY(10px);
        animation:slide-in 0.25s forwards cubic-bezier(0.16, 1, 0.3, 1);
        border:1px solid var(--c-border);
        background:var(--c-surface-2);
    }
    @keyframes slide-in {
        to { opacity: 1; transform: translateY(0); }
    }
</style>

{{-- Embed simulation log data safely as JSON --}}
<script id="simulation-data" type="application/json">
    {!! json_encode($match->simulation_log) !!}
</script>

<script>
    (function() {
        const rawData = document.getElementById('simulation-data');
        if (!rawData) return;

        const entries = JSON.parse(rawData.textContent || '[]');
        const container = document.getElementById('timeline-reveal-container');
        const playPauseBtn = document.getElementById('btn-play-pause');
        const replayBtn = document.getElementById('btn-replay');
        const skipBtn = document.getElementById('btn-skip');
        
        const homeScoreSpan = document.getElementById('replay-home-score');
        const awayScoreSpan = document.getElementById('replay-away-score');
        const statusSpan = document.getElementById('replay-match-status');
        const liveIndicator = document.getElementById('live-indicator');
        const progressBar = document.getElementById('replay-progress');

        const speedBtns = {
            1: document.getElementById('btn-speed-1'),
            2: document.getElementById('btn-speed-2'),
            5: document.getElementById('btn-speed-5')
        };

        let currentIndex = 0;
        let isPaused = false;
        let currentSpeed = 1; // multiplier
        let baseDelay = 1500; // default delay in ms
        let timer = null;

        // Reset display
        homeScoreSpan.textContent = '0';
        awayScoreSpan.textContent = '0';
        progressBar.style.width = '0%';
        container.innerHTML = '';

        function getDelay() {
            return baseDelay / currentSpeed;
        }

        function extractScore(eventText) {
            // Regex for Score: X - Y
            const scoreMatch = eventText.match(/Score:\s*(\d+)\s*-\s*(\d+)/i);
            if (scoreMatch) {
                return { home: parseInt(scoreMatch[1]), away: parseInt(scoreMatch[2]) };
            }
            // Regex for Shootout: X - Y
            const penMatch = eventText.match(/Shootout:\s*(\d+)\s*-\s*(\d+)/i);
            if (penMatch) {
                return { home: parseInt(scoreMatch ? scoreMatch[1] : 0), away: parseInt(scoreMatch ? scoreMatch[2] : 0), penalty: true, penHome: parseInt(penMatch[1]), penAway: parseInt(penMatch[2]) };
            }
            return null;
        }

        function renderEvent(entry) {
            const type = entry.type || 'info';
            let border = 'var(--c-border)';
            let bg = 'var(--c-surface-2)';
            let color = 'var(--c-text-2)';
            let icon = 'ℹ️';

            if (type === 'goal') {
                border = 'rgba(16,185,129,.3)';
                bg = 'rgba(6,78,59,.15)';
                color = '#6ee7b7';
                icon = '⚽';
                // Trigger flash animation on scoreboard
                const scoreBox = homeScoreSpan.parentElement;
                scoreBox.style.animation = 'none';
                setTimeout(() => scoreBox.style.animation = 'goal-flash 0.6s ease', 10);
            } else if (type === 'victory') {
                border = 'rgba(124,58,237,.4)';
                bg = 'rgba(124,58,237,.08)';
                color = '#c4b5fd';
                icon = '🏆';
            } else if (type === 'foul') {
                border = 'rgba(245,158,11,.3)';
                bg = 'rgba(120,53,15,.1)';
                color = '#fcd34d';
                icon = entry.event.includes('🟨') ? '🟨' : '⚠️';
            } else if (type === 'miss') {
                border = 'rgba(239,68,68,.2)';
                bg = 'rgba(69,10,10,.05)';
                color = '#fca5a5';
                icon = '❌';
            } else if (type === 'shootout') {
                border = 'rgba(59,130,246,.2)';
                bg = 'rgba(30,58,138,.1)';
                color = '#93c5fd';
                icon = entry.event.includes('🟢') ? '🟢' : '🔴';
            }

            const item = document.createElement('div');
            item.className = 'feed-item';
            item.style.borderColor = border;
            item.style.background = bg;

            item.innerHTML = `
                <span style="font-weight:700;font-size:.75rem;color:${color};width:50px;text-align:right;flex-shrink:0;padding-top:2px;">
                    ${entry.minute}
                </span>
                <span style="font-size:.875rem;flex-shrink:0;padding-top:1px;">${icon}</span>
                <div style="font-size:.8125rem;color:var(--c-text-2);line-height:1.4;flex-grow:1;">
                    ${entry.event}
                </div>
            `;

            container.appendChild(item);
            container.scrollTop = container.scrollHeight;
        }

        function updateProgress(minuteStr) {
            // Parse progress percentage
            let progress = 0;
            if (minuteStr.includes("'")) {
                const min = parseInt(minuteStr);
                progress = (min / 90) * 80; // regular time counts for up to 80%
            } else if (minuteStr === 'HT') {
                progress = 40;
            } else if (minuteStr === 'FT') {
                progress = 80;
            } else if (minuteStr.toLowerCase().includes('pen') || minuteStr === 'Pens') {
                progress = 95;
            }
            progressBar.style.width = `${progress}%`;
        }

        function runTick() {
            if (isPaused) return;

            if (currentIndex >= entries.length) {
                // Done!
                progressBar.style.width = '100%';
                statusSpan.innerHTML = '<span>COMPLETED</span>';
                liveIndicator.style.background = '#10b981';
                liveIndicator.style.animation = 'none';
                playPauseBtn.style.display = 'none';
                replayBtn.style.display = 'inline-flex';
                return;
            }

            const entry = entries[currentIndex];

            // Update scores if it's a goal or shootout score update
            const scoreData = extractScore(entry.event);
            if (scoreData) {
                homeScoreSpan.textContent = scoreData.home;
                awayScoreSpan.textContent = scoreData.away;
            }

            // Update status text
            if (entry.minute === 'HT') {
                statusSpan.innerHTML = '<span>HALFTIME</span>';
                liveIndicator.style.background = '#f59e0b';
            } else if (entry.minute === 'Pens' || entry.minute.startsWith('Pen')) {
                statusSpan.innerHTML = '<span>PENALTY SHOOTOUT</span>';
                liveIndicator.style.background = '#3b82f6';
            } else if (entry.minute === 'FT') {
                statusSpan.innerHTML = '<span>FULLTIME</span>';
                liveIndicator.style.background = '#10b981';
            } else if (entry.minute.includes("'")) {
                statusSpan.innerHTML = `<span style="color:#ef4444;font-weight:800;animation:pulse-red 1s infinite;margin-right:3px;">●</span> LIVE - ${entry.minute}`;
                liveIndicator.style.background = '#ef4444';
            }

            renderEvent(entry);
            updateProgress(entry.minute);

            currentIndex++;
            timer = setTimeout(runTick, getDelay());
        }

        function startSimulation() {
            clearTimeout(timer);
            isPaused = false;
            playPauseBtn.textContent = '⏸ Pause';
            runTick();
        }

        // --- Event Listeners ---
        playPauseBtn.addEventListener('click', () => {
            if (isPaused) {
                isPaused = false;
                playPauseBtn.textContent = '⏸ Pause';
                runTick();
            } else {
                isPaused = true;
                playPauseBtn.textContent = '▶ Play';
                clearTimeout(timer);
            }
        });

        replayBtn.addEventListener('click', () => {
            container.innerHTML = '';
            currentIndex = 0;
            homeScoreSpan.textContent = '0';
            awayScoreSpan.textContent = '0';
            progressBar.style.width = '0%';
            playPauseBtn.style.display = 'inline-flex';
            replayBtn.style.display = 'none';
            startSimulation();
        });

        skipBtn.addEventListener('click', () => {
            clearTimeout(timer);
            isPaused = true;
            
            // Render remaining events instantly
            while (currentIndex < entries.length) {
                const entry = entries[currentIndex];
                renderEvent(entry);
                const scoreData = extractScore(entry.event);
                if (scoreData) {
                    homeScoreSpan.textContent = scoreData.home;
                    awayScoreSpan.textContent = scoreData.away;
                }
                currentIndex++;
            }

            progressBar.style.width = '100%';
            statusSpan.innerHTML = '<span>COMPLETED</span>';
            liveIndicator.style.background = '#10b981';
            liveIndicator.style.animation = 'none';
            playPauseBtn.style.display = 'none';
            replayBtn.style.display = 'inline-flex';
        });

        // Speed handlers
        Object.keys(speedBtns).forEach(speed => {
            speedBtns[speed].addEventListener('click', () => {
                // remove active class
                Object.values(speedBtns).forEach(btn => {
                    btn.classList.remove('active');
                    btn.style.borderColor = 'var(--c-border)';
                    btn.style.background = 'transparent';
                    btn.style.color = 'var(--c-text-2)';
                });

                // add active class to clicked
                const btn = speedBtns[speed];
                btn.classList.add('active');
                btn.style.borderColor = 'var(--c-violet)';
                btn.style.background = 'var(--c-violet-dim)';
                btn.style.color = '#c4b5fd';

                currentSpeed = parseFloat(speed);
            });
        });

        // Autostart simulation
        setTimeout(startSimulation, 200);

    })();
</script>
