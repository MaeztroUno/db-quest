@extends('layouts.app', ['title' => 'DB Quest — Learn. Explore. Query. Conquer.'])

@section('content')
@php
    $worldsPayload = $worlds->map(function ($world) {
        return [
            'id' => $world->id,
            'number' => $world->number,
            'title' => $world->title,
            'subtitle' => $world->subtitle,
            'description' => $world->description,
            'missions' => $world->missions->map(fn ($m) => [
                'id' => $m->id,
                'slug' => $m->slug,
                'code' => $m->code,
                'title' => $m->title,
                'difficulty' => $m->difficulty,
                'mode' => $m->mode,
                'scenario' => $m->scenario,
                'objective' => $m->objective,
                'xp_reward' => $m->xp_reward,
                'url' => route('missions.show', $m->slug),
            ])->values(),
        ];
    })->values();
@endphp

<!-- Futuristic Hero Section -->
<section class="relative mb-8 overflow-hidden rounded-3xl border border-cyan-400/35 shadow-[0_25px_70px_-15px_rgba(6,182,212,0.35)]">
    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('/images/bg-world-city.jpg');"></div>
    <div class="absolute inset-0 bg-gradient-to-r from-[#040814]/95 via-[#061024]/85 to-[#040814]/65"></div>

    <div class="relative z-10 grid gap-8 p-6 sm:p-10 lg:grid-cols-12 lg:items-center">
        <div class="lg:col-span-7">
            <span class="inline-flex items-center gap-2 rounded-full border border-cyan-400/40 bg-cyan-500/15 px-3.5 py-1 font-mono text-[11px] font-bold uppercase tracking-[0.22em] text-cyan-300">
                <span class="h-2 w-2 animate-pulse rounded-full bg-cyan-300"></span>
                Learn · Explore · Query · Conquer
            </span>

            <h1 class="mt-4 text-3xl sm:text-5xl font-extrabold tracking-tight text-white leading-tight">
                Master Real Databases.<br>
                <span class="bg-gradient-to-r from-cyan-300 via-sky-300 to-indigo-400 bg-clip-text text-transparent">
                    Play Like an Engineer.
                </span>
            </h1>

            <p class="mt-4 max-w-xl text-sm sm:text-base leading-relaxed text-slate-300">
                No fake simulations. Write real SQL against isolated live database sandboxes, defeat corrupted-data Boss Battles, and level up from Apprentice Querier to Senior DBA Commander.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                @auth
                    <a href="{{ route('worlds.index') }}" data-dq-nav
                       class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-6 py-3.5 text-xs sm:text-sm font-extrabold uppercase tracking-wider text-white shadow-[0_0_30px_rgba(6,182,212,0.45)] hover:from-cyan-400 hover:to-indigo-500 transition">
                        <span>▶</span>
                        <span>Enter World Map</span>
                    </a>
                @else
                    <form method="POST" action="{{ route('demo.login', 'student') }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-6 py-3.5 text-xs sm:text-sm font-extrabold uppercase tracking-wider text-white shadow-[0_0_30px_rgba(6,182,212,0.45)] hover:from-cyan-400 hover:to-indigo-500 transition">
                            <span>⚡</span>
                            <span>Instant Play (Demo)</span>
                        </button>
                    </form>
                    <a href="{{ route('login') }}" data-dq-nav
                       class="hud-panel inline-flex items-center gap-2 rounded-2xl px-5 py-3.5 text-xs sm:text-sm font-bold uppercase tracking-wider text-cyan-200 hover:border-cyan-400/50 hover:text-white transition">
                        <span>🔑</span>
                        <span>Sign In</span>
                    </a>
                    <a href="{{ route('register') }}" data-dq-nav
                       class="inline-flex items-center gap-2 rounded-2xl border border-slate-700 bg-slate-950/75 px-5 py-3.5 text-xs sm:text-sm font-bold uppercase tracking-wider text-slate-200 hover:border-indigo-400/50 hover:text-white transition">
                        <span>✨</span>
                        <span>Register</span>
                    </a>
                @endauth
            </div>
        </div>

        <!-- Compact Telemetry Showcase -->
        <div class="grid grid-cols-3 gap-3 lg:col-span-5">
            <div class="hud-panel rounded-2xl p-4 text-center">
                <div class="text-2xl">🌍</div>
                <div class="mt-1 font-mono text-2xl font-extrabold text-cyan-300">{{ $worlds->count() }}</div>
                <div class="text-[10px] font-mono uppercase tracking-widest text-slate-400">Worlds</div>
            </div>
            <div class="hud-panel rounded-2xl p-4 text-center">
                <div class="text-2xl">🎯</div>
                <div class="mt-1 font-mono text-2xl font-extrabold text-emerald-300">{{ $totalMissions }}</div>
                <div class="text-[10px] font-mono uppercase tracking-widest text-slate-400">Quests</div>
            </div>
            <div class="hud-panel rounded-2xl p-4 text-center">
                <div class="text-2xl">⚡</div>
                <div class="mt-1 font-mono text-2xl font-extrabold text-amber-300">{{ number_format($totalXpAvailable) }}</div>
                <div class="text-[10px] font-mono uppercase tracking-widest text-slate-400">Total XP</div>
            </div>
        </div>
    </div>
</section>

<!-- Interactive Feature Icons Showcase -->
<section x-data="{
        activeFeature: 0,
        features: [
            { icon: '🗄️', title: 'Real Isolated Databases', tag: 'LIVE SANDBOX', desc: 'Every student gets an isolated database per mission. CREATE TABLE, INSERT, JOIN, and CREATE INDEX execute on a real engine—never mocked.' },
            { icon: '👾', title: 'Database Boss Battles', tag: 'BOSS ENCOUNTER', desc: 'Tackle emergency production anomalies—hunt down duplicate records, broken relations, and corrupt data to drain the Boss HP bar.' },
            { icon: '⚔️', title: 'SQL Battle Arena', tag: 'COMPETITIVE', desc: 'Race through precision query challenges, earn speed & accuracy XP, unlock badges, and climb the global leaderboard.' },
            { icon: '🛡️', title: 'DBA Simulator Labs', tag: 'ADMINISTRATION', desc: 'Step into the DBA Command Center to optimize slow tables with indexes, inspect schemas, and recover from failures.' },
            { icon: '📱', title: 'Installable PWA', tag: 'CROSS-DEVICE', desc: 'Install DB Quest on Windows, tablets, or Android directly from your browser with offline shell caching.' }
        ]
    }"
    class="mb-8">
    <div class="grid grid-cols-5 gap-2.5 sm:gap-4">
        <template x-for="(feat, idx) in features" :key="idx">
            <button type="button"
                    @click="activeFeature = idx"
                    :title="feat.title"
                    :class="activeFeature === idx
                        ? 'border-cyan-400 bg-cyan-500/20 shadow-[0_0_25px_rgba(6,182,212,0.3)] scale-[1.02]'
                        : 'border-slate-800 bg-slate-950/75 hover:border-cyan-500/40'"
                    class="flex flex-col items-center justify-center rounded-2xl border p-3.5 sm:p-4 text-center backdrop-blur-md transition">
                <span class="text-2xl sm:text-3xl" x-text="feat.icon"></span>
                <span class="mt-2 hidden sm:block font-mono text-[10px] font-bold uppercase tracking-wider text-cyan-300" x-text="feat.tag"></span>
            </button>
        </template>
    </div>

    <div class="hud-panel mt-3 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3.5">
            <span class="text-3xl" x-text="features[activeFeature].icon"></span>
            <div>
                <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-cyan-400" x-text="features[activeFeature].tag"></span>
                <h2 class="text-base sm:text-lg font-extrabold text-white" x-text="features[activeFeature].title"></h2>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-300" x-text="features[activeFeature].desc"></p>
            </div>
        </div>
    </div>
</section>

<!-- Interactive Worlds & Missions Explorer (Illustrated Adventure Map with Winding Paths) -->
<section x-data="{
        worlds: @js($worldsPayload),
        activeWorldId: {{ $worlds->first()?->id ?? 'null' }},
        selectedMission: null,
        get activeWorld() {
            return this.worlds.find(w => w.id === this.activeWorldId) || this.worlds[0] || null;
        },
        nodePosition(idx, total) {
            if (total <= 1) return { x: 50, y: 50 };
            if (total === 2) {
                return idx === 0 ? { x: 28, y: 58 } : { x: 72, y: 38 };
            }
            const stepX = 72 / (total - 1);
            const x = Math.round(14 + idx * stepX);
            const y = idx % 2 === 0 ? 64 : 32;
            return { x, y };
        },
        buildPath(i, total) {
            const p1 = this.nodePosition(i, total);
            const p2 = this.nodePosition(i + 1, total);
            const mx = (p1.x + p2.x) / 2;
            return `M ${p1.x} ${p1.y} C ${mx} ${p1.y}, ${mx} ${p2.y}, ${p2.x} ${p2.y}`;
        }
    }"
    class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="font-mono text-[11px] font-bold uppercase tracking-[0.2em] text-cyan-400">Interactive Quest Preview</span>
            <h2 class="text-xl sm:text-2xl font-extrabold text-white">Explore Worlds &amp; Mission Paths</h2>
        </div>
        <span class="font-mono text-xs text-cyan-300/80">Select a World → Follow the Mission Trail</span>
    </div>

    <!-- World Icon Selector -->
    <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-6">
        <template x-for="world in worlds" :key="world.id">
            <button type="button"
                    @click="activeWorldId = world.id; selectedMission = null"
                    :title="world.title"
                    :class="activeWorldId === world.id
                        ? 'border-cyan-400 bg-cyan-500/20 shadow-[0_0_25px_rgba(6,182,212,0.35)] scale-[1.02]'
                        : 'border-slate-800 bg-slate-950/75 hover:border-cyan-500/40'"
                    class="flex flex-col items-center rounded-2xl border p-3 text-center backdrop-blur-md transition">
                <span class="font-mono text-[10px] font-bold text-cyan-400" x-text="'W0' + world.number"></span>
                <span class="my-1 text-2xl">
                    <span x-show="world.number === 1">🧱</span>
                    <span x-show="world.number === 2">🔗</span>
                    <span x-show="world.number === 3">🧭</span>
                    <span x-show="world.number === 4">💻</span>
                    <span x-show="world.number === 5">🔥</span>
                    <span x-show="world.number === 6">🛡️</span>
                </span>
                <span class="line-clamp-1 text-[11px] font-bold text-white" x-text="world.title"></span>
                <span class="mt-1 rounded-full bg-slate-900/90 px-2 py-0.5 font-mono text-[10px] text-slate-300"
                      x-text="world.missions.length + ' Quest(s)'"></span>
            </button>
        </template>
    </div>

    <!-- Illustrated Adventure Map Canvas with Winding Paths -->
    <template x-if="activeWorld">
        <div class="relative overflow-hidden rounded-3xl border-2 border-cyan-400/50 shadow-[0_25px_70px_-15px_rgba(6,182,212,0.4)]">
            <div class="relative z-20 flex flex-wrap items-center justify-between gap-3 border-b border-cyan-400/30 bg-[#070f22]/90 px-5 py-3.5 backdrop-blur-md">
                <div>
                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.25em] text-cyan-300"
                          x-text="'WORLD 0' + activeWorld.number + ' · LEVEL SELECTOR'"></span>
                    <h3 class="text-lg sm:text-xl font-extrabold text-white" x-text="activeWorld.title"></h3>
                </div>
                <span class="rounded-xl border border-cyan-400/35 bg-cyan-500/15 px-3.5 py-1.5 font-mono text-xs font-bold text-cyan-200"
                      x-text="activeWorld.missions.length + ' Sequential Mission(s)'"></span>
            </div>

            <div class="relative min-h-[400px] h-[400px] sm:h-[450px] w-full overflow-hidden bg-slate-950">
                <img :src="'/images/bg-world-' + activeWorld.number + '.jpg'"
                     :alt="activeWorld.title"
                     class="absolute inset-0 h-full w-full object-cover transition-opacity duration-500" />
                <div class="absolute inset-0 bg-gradient-to-b from-[#040916]/35 via-[#040916]/15 to-[#040916]/55"></div>

                <template x-if="activeWorld.missions.length === 0">
                    <div class="relative z-20 flex h-full items-center justify-center">
                        <div class="hud-panel rounded-2xl px-6 py-4 text-sm text-slate-300">
                            New missions arriving soon in this sector.
                        </div>
                    </div>
                </template>

                <!-- Winding SVG Paths -->
                <svg x-show="activeWorld.missions.length > 1"
                     viewBox="0 0 100 100"
                     preserveAspectRatio="none"
                     class="pointer-events-none absolute inset-0 z-10 h-full w-full">
                    <template x-for="(mission, idx) in activeWorld.missions" :key="'lpath-' + mission.id">
                        <template x-if="idx < activeWorld.missions.length - 1">
                            <g>
                                <path :d="buildPath(idx, activeWorld.missions.length)"
                                      fill="none"
                                      stroke="rgba(34, 211, 238, 0.4)"
                                      stroke-width="2.6"
                                      stroke-linecap="round" />
                                <path :d="buildPath(idx, activeWorld.missions.length)"
                                      fill="none"
                                      stroke="#22d3ee"
                                      stroke-width="1.1"
                                      stroke-dasharray="2.5 2"
                                      stroke-linecap="round" />
                            </g>
                        </template>
                    </template>
                </svg>

                <!-- Positioned Mission Nodes -->
                <div class="relative z-20 h-full w-full">
                    <template x-for="(mission, idx) in activeWorld.missions" :key="'lnode-' + mission.id">
                        <div class="absolute -translate-x-1/2 -translate-y-1/2"
                             :style="`left: ${nodePosition(idx, activeWorld.missions.length).x}%; top: ${nodePosition(idx, activeWorld.missions.length).y}%;`">
                            <button type="button"
                                    @click="selectedMission = mission"
                                    :title="mission.code + ': ' + mission.title"
                                    class="group relative flex flex-col items-center focus:outline-none">
                                <div :class="mission.difficulty === 'boss'
                                        ? 'border-rose-400 bg-rose-950/90 text-rose-200 shadow-[0_0_30px_rgba(244,63,94,0.65)] animate-pulse'
                                        : 'border-cyan-300 bg-slate-950/90 text-cyan-200 shadow-[0_0_28px_rgba(6,182,212,0.55)]'"
                                     class="relative flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-full border-4 text-2xl sm:text-3xl transition duration-200 group-hover:scale-110">
                                    <span x-show="mission.difficulty === 'boss'">👾</span>
                                    <span x-show="mission.difficulty !== 'boss' && mission.mode === 'dba'">🛡️</span>
                                    <span x-show="mission.difficulty !== 'boss' && mission.mode === 'arena'">⚔️</span>
                                    <span x-show="mission.difficulty !== 'boss' && mission.mode === 'adventure'">⚡</span>

                                    <span class="absolute -bottom-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full border border-white/30 bg-slate-900 font-mono text-[11px] font-extrabold text-white"
                                          x-text="idx + 1"></span>
                                </div>

                                <span class="mt-2 rounded-xl border border-white/15 bg-[#060c1a]/90 px-2.5 py-1 font-mono text-[11px] font-bold text-white shadow-lg backdrop-blur-sm"
                                      x-text="mission.title"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>

    <!-- Mission Preview Modal -->
    <div x-show="selectedMission !== null"
         x-transition.opacity
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm"
         @click.self="selectedMission = null"
         @keydown.escape.window="selectedMission = null">
        <template x-if="selectedMission">
            <div :class="selectedMission.difficulty === 'boss' ? 'hud-panel-boss' : 'hud-panel'"
                 class="w-full max-w-lg rounded-3xl p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="font-mono text-xs font-bold uppercase tracking-widest text-cyan-400"
                              x-text="selectedMission.code + ' · ' + selectedMission.difficulty"></span>
                        <h3 class="mt-1 text-xl font-extrabold text-white" x-text="selectedMission.title"></h3>
                    </div>
                    <button type="button" @click="selectedMission = null"
                            class="rounded-xl border border-slate-700 bg-slate-950/80 px-2.5 py-1 text-xs font-bold text-slate-300 hover:text-white">
                        ✕
                    </button>
                </div>

                <div class="mt-4 space-y-3 text-sm">
                    <div class="rounded-2xl border border-slate-800 bg-slate-950/75 p-4">
                        <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-cyan-400">Scenario</span>
                        <p class="mt-1 text-slate-200" x-text="selectedMission.scenario"></p>
                    </div>
                    <div class="rounded-2xl border border-slate-800 bg-slate-950/75 p-4">
                        <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-amber-400">Objective</span>
                        <p class="mt-1 text-white" x-text="selectedMission.objective"></p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-between gap-3">
                    <span class="rounded-full border border-amber-400/35 bg-amber-500/15 px-3.5 py-1.5 font-mono text-xs font-bold text-amber-300"
                          x-text="'Reward: +' + selectedMission.xp_reward + ' XP'"></span>
                    <a :href="selectedMission.url" data-dq-nav
                       class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-5 py-2.5 text-xs font-extrabold uppercase tracking-wider text-white shadow-[0_0_25px_rgba(6,182,212,0.45)] hover:from-cyan-400 hover:to-indigo-500 transition">
                        <span>▶ Play Mission</span>
                    </a>
                </div>
            </div>
        </template>
    </div>
</section>
@endsection
