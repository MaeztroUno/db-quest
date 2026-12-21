<div wire:poll.2s>
    <!-- Header -->
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ $isOwnerInstructor ? route('instructor.index') : route('sections.index') }}"
               class="hud-panel flex h-10 w-10 items-center justify-center rounded-xl text-sm font-bold text-slate-200 hover:border-cyan-400/50 transition" title="Back">
                ←
            </a>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold uppercase tracking-widest text-amber-300">⚔️ {{ $room->room_code }}</span>
                    <span class="text-slate-600">·</span>
                    <span class="text-xs text-slate-300">{{ $room->section->name }}</span>
                    @if($currentRound)
                        <span class="rounded-full border border-cyan-400/40 bg-cyan-500/15 px-2.5 py-0.5 font-mono text-[10px] font-bold uppercase text-cyan-300">
                            Round {{ $currentRound->sort_order }} / {{ max(1, $totalRounds) }}
                        </span>
                    @endif
                    <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold uppercase {{ $room->status === 'live' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">
                        {{ $room->status }}
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white">{{ $room->title }}</h1>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Live Countdown Timer -->
            @if($currentRound)
                <div class="rounded-2xl border px-4 py-2 text-center {{ $currentRound->status === 'scored' || $remainingSeconds === 0 ? 'border-rose-500/45 bg-rose-950/40' : 'border-amber-400/45 bg-amber-950/30' }}">
                    <span class="block font-mono text-[10px] uppercase tracking-wider text-slate-300">
                        {{ $currentRound->status === 'scored' ? 'Round Scored' : 'Time Remaining' }}
                    </span>
                    <span class="font-mono text-lg font-extrabold {{ $remainingSeconds <= 10 ? 'text-rose-300 animate-pulse' : 'text-amber-300' }}">
                        {{ gmdate('i:s', $remainingSeconds) }}
                    </span>
                </div>
            @endif

            @if($membership?->group)
                <div class="rounded-2xl border border-cyan-400/40 bg-cyan-500/15 px-4 py-2 text-right">
                    <span class="block font-mono text-[10px] uppercase text-cyan-300">Active Squad</span>
                    <span class="text-sm font-extrabold text-white">🛡️ {{ $membership->group->name }}</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Instructor-Only Live Board Controls -->
    @if($isOwnerInstructor && $room->status === 'live')
        <div class="hud-panel mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl p-4">
            <div>
                <span class="font-mono text-[11px] font-bold uppercase tracking-widest text-indigo-300">Instructor Live Board Controls</span>
                <p class="text-xs text-slate-300">Points are tallied only after the round timer ends. Only you can advance to the next mission.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @if($currentRound && $currentRound->status === 'active')
                    <button wire:click="scoreCurrentRound" wire:loading.attr="disabled" type="button"
                            class="rounded-xl border border-amber-400/45 bg-amber-500/20 px-4 py-2 text-xs font-bold uppercase tracking-wider text-amber-200 hover:bg-amber-500/30 transition">
                        ⏹ End Timer &amp; Score Round
                    </button>
                @endif
                <button wire:click="nextRound" wire:loading.attr="disabled" type="button"
                        class="rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-5 py-2 text-xs font-extrabold uppercase tracking-wider text-white shadow-[0_0_20px_rgba(6,182,212,0.35)] hover:from-cyan-400 hover:to-indigo-500 transition">
                    {{ $hasNextRound ? '⏭ Proceed to Next Mission →' : '🏁 Finish & Close Showdown' }}
                </button>
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left: Live Group Leaderboard + Problem Briefing -->
        <div class="space-y-5 lg:col-span-5">
            <div class="hud-panel-boss rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-xs font-bold uppercase tracking-widest text-amber-300">🏆 Live Group Leaderboard</span>
                    <span class="font-mono text-[10px] text-slate-400">Scored After Timer</span>
                </div>

                <div class="mt-3 space-y-2">
                    @foreach($leaderboard as $idx => $entry)
                        <div class="flex items-center justify-between rounded-xl border px-3.5 py-2.5 text-xs {{ $entry['round_scored'] ? 'border-emerald-500/45 bg-emerald-950/35' : ($entry['round_submitted'] ? 'border-cyan-500/45 bg-cyan-950/30' : 'border-slate-800 bg-slate-950/75') }}">
                            <div class="flex items-center gap-2.5">
                                <span class="font-mono font-bold {{ $idx === 0 && $entry['total_score'] > 0 ? 'text-amber-300' : 'text-slate-400' }}">#{{ $idx + 1 }}</span>
                                <div>
                                    <div class="font-bold text-white">{{ $entry['group_name'] }}</div>
                                    @if($entry['round_scored'])
                                        <div class="text-[10px] text-emerald-300">✓ Round Scored (+{{ $entry['round_points'] }} pts · {{ $entry['author'] }})</div>
                                    @elseif($entry['round_submitted'])
                                        <div class="text-[10px] text-cyan-300">🔒 Answer Locked · Points pending timer</div>
                                    @else
                                        <div class="text-[10px] text-slate-500">Waiting for group submission...</div>
                                    @endif
                                </div>
                            </div>
                            <span class="font-mono font-bold {{ $entry['total_score'] > 0 ? 'text-amber-300' : 'text-slate-400' }}">
                                {{ $entry['total_score'] }} pts
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="hud-panel rounded-2xl p-5">
                <span class="font-mono text-[11px] font-bold uppercase tracking-widest text-cyan-400">{{ $activeMission->code }} · Active Challenge</span>
                <h2 class="mt-1 text-base font-bold text-white">{{ $activeMission->title }}</h2>
                <p class="mt-2 text-xs leading-relaxed text-slate-300">{{ $activeMission->scenario }}</p>
                <div class="mt-3 border-t border-slate-800 pt-3">
                    <span class="font-mono text-[10px] font-bold uppercase text-amber-400">Objective</span>
                    <p class="mt-1 text-xs text-white">{{ $activeMission->objective }}</p>
                </div>
            </div>
        </div>

        <!-- Right: Group SQL Terminal -->
        <div class="space-y-5 lg:col-span-7">
            <div class="hud-panel rounded-2xl p-5">
                <div class="mb-3 flex items-center justify-between">
                    <span class="font-mono text-xs font-bold uppercase tracking-widest text-cyan-300">Group SQL Submission</span>
                    @if($membership?->group)
                        @php
                            $roundClosed = ! $currentRound || $currentRound->status !== 'active' || $remainingSeconds === 0 || $room->status !== 'live';
                        @endphp
                        <button wire:click="executeSql"
                                wire:loading.attr="disabled"
                                @disabled($groupLockedThisRound || $roundClosed)
                                type="button"
                                class="rounded-xl bg-gradient-to-r from-amber-500 to-rose-600 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-white disabled:opacity-50">
                            <span wire:loading.remove wire:target="executeSql">
                                {{ $groupLockedThisRound ? '🔒 Group Locked' : ($roundClosed ? '⏳ Waiting for Instructor' : '▶ Submit Group SQL') }}
                            </span>
                            <span wire:loading wire:target="executeSql">⏳</span>
                        </button>
                    @endif
                </div>

                <textarea wire:model="sql"
                          rows="9"
                          spellcheck="false"
                          @disabled($groupLockedThisRound || ! $membership?->group || $room->status !== 'live' || ($currentRound && $currentRound->status !== 'active'))
                          class="w-full rounded-xl border border-slate-800 bg-slate-950 p-4 font-mono text-sm text-cyan-100 focus:border-amber-400 focus:outline-none disabled:opacity-60"></textarea>
            </div>

            @if($feedbackMessage)
                <div class="rounded-2xl border p-4 text-sm {{ $lastPassed ? 'border-emerald-400/45 bg-emerald-950/40 text-emerald-100' : 'border-rose-500/45 bg-rose-950/40 text-rose-100' }}">
                    {{ $feedbackMessage }}
                </div>
            @endif

            @if($errorMessage)
                <pre class="overflow-x-auto rounded-xl border border-rose-500/35 bg-rose-950/30 p-3.5 font-mono text-xs text-rose-200">{{ $errorMessage }}</pre>
            @elseif(!empty($columns))
                <div class="hud-panel overflow-x-auto rounded-2xl p-4">
                    <table class="w-full text-left font-mono text-xs">
                        <thead class="text-cyan-300">
                            <tr>
                                @foreach($columns as $col)
                                    <th class="border-b border-slate-800 px-3 py-2">{{ $col }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/70">
                            @foreach($rows as $row)
                                <tr>
                                    @foreach($row as $val)
                                        <td class="px-3 py-2 text-slate-200">{{ $val === null ? 'NULL' : $val }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
