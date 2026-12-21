@extends('layouts.app', ['title' => 'World Map — DB Quest'])

@section('content')
@php
    $xpInLevel = $user->xp % 250;
    $xpProgress = min(100, (int) round(($xpInLevel / 250) * 100));
    $campaignPct = $totalMissions > 0 ? min(100, (int) round((count($completedIds) / $totalMissions) * 100)) : 0;

    $worldsPayload = $worlds->map(function ($world) use ($completedIds, $user) {
        $missions = $world->missions->values();
        $mapped = $missions->map(function ($m, $idx) use ($missions, $completedIds, $user) {
            $prev = $idx > 0 ? $missions[$idx - 1] : null;
            $unlocked = $user->isInstructor() || $prev === null || in_array($prev->id, $completedIds, true);

            return [
                'id' => $m->id,
                'slug' => $m->slug,
                'code' => $m->code,
                'title' => $m->title,
                'difficulty' => $m->difficulty,
                'mode' => $m->mode,
                'scenario' => $m->scenario,
                'objective' => $m->objective,
                'xp_reward' => $m->xp_reward,
                'cleared' => in_array($m->id, $completedIds, true),
                'unlocked' => $unlocked,
                'prev_label' => $prev ? "{$prev->code}: {$prev->title}" : null,
                'url' => route('missions.show', $m->slug),
            ];
        })->values();

        return [
            'id' => $world->id,
            'number' => $world->number,
            'slug' => $world->slug,
            'title' => $world->title,
            'subtitle' => $world->subtitle,
            'description' => $world->description,
            'missions' => $mapped,
        ];
    })->values();
@endphp

<!-- Compact Futuristic Player HUD -->
<section class="hud-panel mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl p-4 sm:px-6">
    <div class="flex items-center gap-3.5">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-cyan-400/50 bg-cyan-500/15 font-mono text-base font-extrabold text-cyan-200">
            {{ strtoupper(substr($user->name, 0, 2)) }}
        </div>
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-base sm:text-lg font-extrabold text-white">{{ $user->name }}</h1>
                <span class="rounded-full border border-amber-400/35 bg-amber-500/15 px-2 py-0.5 font-mono text-[10px] font-bold text-amber-300">
                    LVL {{ $user->level }}
                </span>
            </div>
            <div class="mt-1.5 flex items-center gap-2.5">
                <div class="h-2 w-36 sm:w-48 overflow-hidden rounded-full border border-cyan-500/30 bg-slate-950/90">
                    <div class="h-full rounded-full bg-gradient-to-r from-cyan-400 to-indigo-500" style="width: {{ $xpProgress }}%"></div>
                </div>
                <span class="font-mono text-[11px] text-cyan-200">{{ $xpInLevel }}/250 XP</span>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <div class="flex items-center gap-1.5 rounded-xl border border-white/10 bg-slate-950/80 px-3 py-1.5 font-mono text-xs text-cyan-300" title="Total XP">
            <span>⚡</span><span>{{ number_format($user->xp) }}</span>
        </div>
        <div class="flex items-center gap-1.5 rounded-xl border border-white/10 bg-slate-950/80 px-3 py-1.5 font-mono text-xs text-emerald-300" title="Campaign Progress">
            <span>✓</span><span>{{ count($completedIds) }}/{{ $totalMissions }}</span>
        </div>
        <div class="flex items-center gap-1.5 rounded-xl border border-white/10 bg-slate-950/80 px-3 py-1.5 font-mono text-xs text-amber-300" title="Badges">
            <span>★</span><span>{{ $achievements->count() }}</span>
        </div>
        @if($nextMission)
            <a href="{{ route('missions.show', $nextMission->slug) }}"
               title="Continue: {{ $nextMission->code }} — {{ $nextMission->title }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-white shadow-[0_0_20px_rgba(6,182,212,0.4)] hover:from-cyan-400 hover:to-indigo-500 transition">
                <span>▶</span><span>Next</span>
            </a>
        @endif
    </div>
</section>

<!-- Interactive World Selector + Adventure Path Map -->
<div x-data="{
        worlds: @js($worldsPayload),
        activeWorldId: {{ $worlds->first()?->id ?? 'null' }},
        selectedMission: null,
        get activeWorld() {
            return this.worlds.find(w => w.id === this.activeWorldId) || this.worlds[0] || null;
        },
        selectWorld(id) {
            this.activeWorldId = id;
            this.selectedMission = null;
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
        },
        isCurrentActive(mission, idx, list) {
            if (!mission.unlocked || mission.cleared) return false;
            return idx === 0 || list[idx - 1].cleared;
        },
        handleNodeClick(mission) {
            if (!mission.unlocked) {
                if (window.dqNotify) {
                    window.dqNotify({
                        icon: 'warning',
                        title: 'Path Locked',
                        text: `Complete '${mission.prev_label}' first to unlock ${mission.code}.`,
                        delayMs: 180,
                    });
                }
                return;
            }
            this.selectedMission = mission;
        }
     }"
     class="space-y-5">

    <!-- Mode Filter + 6-World Selector Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @foreach([
                'all' => ['icon' => '🌌', 'label' => 'All'],
                'adventure' => ['icon' => '🗺️', 'label' => 'Adventure'],
                'arena' => ['icon' => '⚔️', 'label' => 'Arena'],
                'dba' => ['icon' => '🛡️', 'label' => 'DBA'],
            ] as $key => $item)
                <a href="{{ route('worlds.index', ['mode' => $key]) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-bold uppercase tracking-wider transition {{ $mode === $key ? 'bg-cyan-500 text-slate-950 shadow-[0_0_15px_rgba(6,182,212,0.4)]' : 'hud-panel text-slate-300 hover:border-cyan-400/40 hover:text-white' }}">
                    <span>{{ $item['icon'] }}</span><span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
        <span class="font-mono text-[11px] uppercase tracking-widest text-cyan-300/80">
            Finish Mission 1 to unlock the path →
        </span>
    </div>

    <!-- 6 World Portal Buttons -->
    <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-6">
        <template x-for="world in worlds" :key="world.id">
            <button type="button"
                    @click="selectWorld(world.id)"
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
                      x-text="world.missions.filter(m => m.cleared).length + '/' + world.missions.length"></span>
            </button>
        </template>
    </div>

    <!-- Illustrated Adventure Map Canvas with Winding Paths -->
    <template x-if="activeWorld">
        <section class="relative overflow-hidden rounded-3xl border-2 border-cyan-400/50 shadow-[0_25px_70px_-15px_rgba(6,182,212,0.4)]">
            <!-- Map Top Plaque (like Super Adventure World Map) -->
            <div class="relative z-20 flex flex-wrap items-center justify-between gap-3 border-b border-cyan-400/30 bg-[#070f22]/90 px-5 py-3.5 backdrop-blur-md">
                <div>
                    <span class="font-mono text-[10px] font-bold uppercase tracking-[0.25em] text-cyan-300"
                          x-text="'WORLD 0' + activeWorld.number + ' · LEVEL SELECTOR'"></span>
                    <h2 class="text-lg sm:text-xl font-extrabold text-white" x-text="activeWorld.title"></h2>
                </div>
                <div class="rounded-xl border border-amber-400/40 bg-amber-500/15 px-3.5 py-1.5 font-mono text-xs font-bold text-amber-200"
                     x-text="'Progress: ' + activeWorld.missions.filter(m => m.cleared).length + ' / ' + activeWorld.missions.length"></div>
            </div>

            <!-- Interactive Terrain Canvas (unique map per world) -->
            <div class="relative min-h-[440px] h-[440px] sm:h-[490px] w-full overflow-hidden bg-slate-950">
                <img :src="'/images/bg-world-' + activeWorld.number + '.jpg'"
                     :alt="activeWorld.title"
                     class="absolute inset-0 h-full w-full object-cover transition-opacity duration-500" />
                <div class="absolute inset-0 bg-gradient-to-b from-[#040916]/35 via-[#040916]/15 to-[#040916]/55"></div>

                <template x-if="activeWorld.missions.length === 0">
                    <div class="relative z-20 flex h-full items-center justify-center">
                        <div class="hud-panel rounded-2xl px-6 py-4 text-sm text-slate-300">
                            No missions in this sector for the selected mode filter.
                        </div>
                    </div>
                </template>

                <!-- Winding SVG Paths connecting Missions 1 -> 2 -> 3 ... -->
                <svg x-show="activeWorld.missions.length > 1"
                     viewBox="0 0 100 100"
                     preserveAspectRatio="none"
                     class="pointer-events-none absolute inset-0 z-10 h-full w-full">
                    <template x-for="(mission, idx) in activeWorld.missions" :key="'path-' + mission.id">
                        <template x-if="idx < activeWorld.missions.length - 1">
                            <g>
                                <!-- Outer glow path -->
                                <path :d="buildPath(idx, activeWorld.missions.length)"
                                      fill="none"
                                      :stroke="mission.cleared ? 'rgba(34, 211, 238, 0.45)' : 'rgba(15, 23, 42, 0.7)'"
                                      stroke-width="2.6"
                                      stroke-linecap="round" />
                                <!-- Inner dashed energy trail -->
                                <path :d="buildPath(idx, activeWorld.missions.length)"
                                      fill="none"
                                      :stroke="mission.cleared ? '#22d3ee' : '#64748b'"
                                      stroke-width="1.1"
                                      stroke-dasharray="2.5 2"
                                      stroke-linecap="round" />
                            </g>
                        </template>
                    </template>
                </svg>

                <!-- Positioned Mission Nodes along the Trail -->
                <div class="relative z-20 h-full w-full">
                    <template x-for="(mission, idx) in activeWorld.missions" :key="'node-' + mission.id">
                        <div class="absolute -translate-x-1/2 -translate-y-1/2"
                             :style="`left: ${nodePosition(idx, activeWorld.missions.length).x}%; top: ${nodePosition(idx, activeWorld.missions.length).y}%;`">
                            <button type="button"
                                    @click="handleNodeClick(mission)"
                                    :title="mission.unlocked ? (mission.code + ': ' + mission.title) : ('Locked — Complete ' + mission.prev_label + ' first')"
                                    class="group relative flex flex-col items-center focus:outline-none">
                                <!-- Active Player Marker -->
                                <span x-show="isCurrentActive(mission, idx, activeWorld.missions)"
                                      class="mb-1 animate-bounce rounded-full border border-amber-300/60 bg-amber-500/90 px-2 py-0.5 font-mono text-[10px] font-extrabold uppercase text-slate-950 shadow-lg">
                                    ★ Play
                                </span>

                                <!-- Node Circle -->
                                <div :class="!mission.unlocked
                                        ? 'border-slate-600 bg-slate-950/90 text-slate-500 opacity-75'
                                        : (mission.cleared
                                            ? 'border-emerald-300 bg-emerald-950/90 text-emerald-200 shadow-[0_0_25px_rgba(16,185,129,0.55)]'
                                            : (mission.difficulty === 'boss'
                                                ? 'border-rose-400 bg-rose-950/90 text-rose-200 shadow-[0_0_30px_rgba(244,63,94,0.65)] animate-pulse'
                                                : 'border-cyan-300 bg-slate-950/90 text-cyan-200 shadow-[0_0_28px_rgba(6,182,212,0.55)]'))"
                                     class="relative flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-full border-4 text-2xl sm:text-3xl transition duration-200 group-hover:scale-110">
                                    <span x-show="!mission.unlocked">🔒</span>
                                    <span x-show="mission.unlocked && mission.cleared">✓</span>
                                    <span x-show="mission.unlocked && !mission.cleared && mission.difficulty === 'boss'">👾</span>
                                    <span x-show="mission.unlocked && !mission.cleared && mission.difficulty !== 'boss' && mission.mode === 'dba'">🛡️</span>
                                    <span x-show="mission.unlocked && !mission.cleared && mission.difficulty !== 'boss' && mission.mode === 'arena'">⚔️</span>
                                    <span x-show="mission.unlocked && !mission.cleared && mission.difficulty !== 'boss' && mission.mode === 'adventure'">⚡</span>

                                    <!-- Step Number Badge -->
                                    <span class="absolute -bottom-1 -right-1 flex h-6 w-6 items-center justify-center rounded-full border border-white/30 bg-slate-900 font-mono text-[11px] font-extrabold text-white"
                                          x-text="idx + 1"></span>
                                </div>

                                <!-- Compact Map Plaque -->
                                <span class="mt-2 rounded-xl border border-white/15 bg-[#060c1a]/90 px-2.5 py-1 font-mono text-[11px] font-bold text-white shadow-lg backdrop-blur-sm"
                                      x-text="mission.title"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </section>
    </template>

    <!-- Mission Briefing Modal -->
    <div x-show="selectedMission !== null"
         x-transition.opacity
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm"
         @click.self="selectedMission = null"
         @keydown.escape.window="selectedMission = null">
        <template x-if="selectedMission">
            <div :class="selectedMission.difficulty === 'boss' ? 'hud-panel-boss' : 'hud-panel'"
                 class="w-full max-w-lg rounded-3xl p-6 sm:p-7 shadow-2xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="font-mono text-xs font-bold uppercase tracking-widest"
                              :class="selectedMission.difficulty === 'boss' ? 'text-rose-400' : 'text-cyan-400'"
                              x-text="selectedMission.code + ' · ' + selectedMission.difficulty"></span>
                        <h3 class="mt-1 text-2xl font-extrabold text-white" x-text="selectedMission.title"></h3>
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
                    <a :href="selectedMission.url"
                       class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-6 py-3 text-xs font-extrabold uppercase tracking-wider text-white shadow-[0_0_25px_rgba(6,182,212,0.45)] hover:from-cyan-400 hover:to-indigo-500 transition">
                        <span>▶ Enter Mission Terminal</span>
                    </a>
                </div>
            </div>
        </template>
    </div>
</div>
@endsection
