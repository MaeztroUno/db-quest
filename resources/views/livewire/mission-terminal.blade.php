@php
    $isBoss = $mission->difficulty === 'boss';
    $panelClass = $isBoss ? 'hud-panel-boss' : 'hud-panel';
@endphp

<div>
    <!-- Top Breadcrumb & Mission Status -->
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('worlds.index') }}" data-dq-nav title="Back to World Map"
               class="hud-panel flex h-10 w-10 items-center justify-center rounded-xl text-sm font-bold text-slate-200 hover:border-cyan-400/50 hover:text-white transition">
                ←
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-mono text-xs font-bold uppercase tracking-widest {{ $isBoss ? 'text-rose-400' : 'text-cyan-400' }}">
                        {{ $mission->code }}
                    </span>
                    <span class="text-slate-600">·</span>
                    <span class="text-xs text-slate-300">Sector {{ sprintf('%02d', $mission->world->number) }}: {{ $mission->world->title }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white">{{ $mission->title }}</h1>
            </div>
        </div>

        <div class="flex items-center gap-3">
            @if($isCompleted)
                <span class="rounded-full border border-emerald-400/40 bg-emerald-500/20 px-3.5 py-1 text-xs font-bold uppercase text-emerald-300 shadow-[0_0_15px_rgba(16,185,129,0.25)]">
                    ✓ Mission Cleared
                </span>
            @endif
            <span class="rounded-full border border-amber-400/35 bg-amber-500/15 px-3.5 py-1 font-mono text-xs font-bold text-amber-300">
                +{{ $mission->xp_reward }} XP
            </span>
        </div>
    </div>

    @if($isBoss)
        @php
            $bossHp = $isCompleted ? 0 : ($mission->boss_max_hp ?? 1000);
            $bossPct = $isCompleted ? 0 : 100;
        @endphp
        <div class="hud-panel-boss mb-5 rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider">
                <span class="flex items-center gap-2 text-rose-300">
                    <span class="h-2 w-2 animate-ping rounded-full bg-rose-400"></span>
                    Boss Encounter: {{ $mission->title }}
                </span>
                <span class="font-mono text-rose-200">CORE HP {{ $bossHp }} / {{ $mission->boss_max_hp ?? 1000 }}</span>
            </div>
            <div class="mt-2.5 h-3.5 w-full overflow-hidden rounded-full border border-rose-500/30 bg-slate-950/90 p-0.5">
                <div class="h-full rounded-full bg-gradient-to-r from-rose-600 via-orange-500 to-amber-400 transition-all duration-700" style="width: {{ $bossPct }}%"></div>
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left Column: Briefing & Interactive Live Sandbox Schema -->
        <div class="space-y-5 lg:col-span-4">
            <div class="{{ $panelClass }} rounded-2xl p-5">
                <span class="font-mono text-[11px] font-bold uppercase tracking-[0.2em] text-cyan-400">Mission Scenario</span>
                <p class="mt-2 text-sm leading-relaxed text-slate-200">{{ $mission->scenario }}</p>

                <div class="mt-4 border-t border-slate-800/90 pt-4">
                    <span class="font-mono text-[11px] font-bold uppercase tracking-[0.2em] text-amber-400">Objective</span>
                    <p class="mt-2 text-sm leading-relaxed text-white">{{ $mission->objective }}</p>
                </div>

                @if($mission->hint)
                    <div class="mt-4">
                        <button wire:click="toggleHint" type="button" title="Toggle Tactical Hint"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-cyan-500/30 bg-cyan-500/10 px-3 py-1.5 text-xs font-semibold text-cyan-300 hover:bg-cyan-500/20 transition">
                            <span>💡</span>
                            <span>{{ $showHint ? 'Hide' : 'Hint' }}</span>
                        </button>
                        @if($showHint)
                            <pre class="mt-2.5 overflow-x-auto rounded-xl border border-cyan-500/25 bg-slate-950/90 p-3 font-mono text-xs text-cyan-200">{{ $mission->hint }}</pre>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Interactive Live Sandbox Schema Explorer -->
            <div class="{{ $panelClass }} rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[11px] font-bold uppercase tracking-[0.2em] text-emerald-400">Live Sandbox Schema</span>
                    <span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-0.5 font-mono text-[10px] text-emerald-300">Isolated DB</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-400">Click <strong>Preview</strong> on any table to inspect live sample rows.</p>

                <div class="mt-3 space-y-3">
                    @foreach($schemaOverview as $table)
                        <div class="rounded-xl border border-slate-800/90 bg-slate-950/80 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-white">{{ $table['name'] }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[11px] text-slate-400">{{ $table['row_count'] }} rows</span>
                                    <button wire:click="previewTable('{{ $table['name'] }}')"
                                            wire:loading.attr="disabled"
                                            type="button"
                                            title="Preview 5 live rows from {{ $table['name'] }}"
                                            class="rounded-md border border-cyan-500/30 bg-cyan-500/10 px-2 py-0.5 font-mono text-[11px] font-semibold text-cyan-300 hover:bg-cyan-500/20 transition">
                                        👁
                                    </button>
                                </div>
                            </div>
                            <ul class="mt-2 space-y-1">
                                @foreach($table['columns'] as $col)
                                    <li class="flex items-center justify-between font-mono text-[11px]">
                                        <span class="text-slate-300">
                                            @if($col['pk'])
                                                <span class="text-amber-300" title="Primary Key">PK</span>
                                            @endif
                                            {{ $col['name'] }}
                                        </span>
                                        <span class="text-slate-500">{{ $col['type'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Column: SQL Terminal, Helpers & Live Results -->
        <div class="space-y-5 lg:col-span-8">
            <div class="{{ $panelClass }} rounded-2xl p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-2.5 w-2.5 animate-pulse rounded-full bg-cyan-400 shadow-[0_0_10px_#22d3ee]"></span>
                        <span class="font-mono text-xs font-bold uppercase tracking-widest text-slate-100">SQL Command Terminal</span>
                        <span class="hidden sm:inline text-xs text-slate-400">(Ctrl + Enter to execute)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button wire:click="resetSandbox" wire:loading.attr="disabled" type="button" title="Reset Sandbox Database"
                                class="rounded-xl border border-slate-700 bg-slate-950/90 px-3 py-2 text-xs font-bold text-slate-300 hover:border-amber-400/50 hover:text-amber-200 transition">
                            ↺
                        </button>
                        <button wire:click="executeSql" wire:loading.attr="disabled" type="button" title="Execute SQL (Ctrl+Enter)"
                                class="rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-white shadow-[0_0_22px_rgba(6,182,212,0.4)] hover:from-cyan-400 hover:to-indigo-500 transition">
                            <span wire:loading.remove wire:target="executeSql">▶ Run</span>
                            <span wire:loading wire:target="executeSql">⏳</span>
                        </button>
                    </div>
                </div>

                <!-- SQL Editor (Monaco loaded dynamically after Livewire boots, with fallback textarea) -->
                <div wire:ignore
                     x-data="{
                         editorInstance: null,
                         insertSnippet(snippet) {
                             if (this.editorInstance) {
                                 const model = this.editorInstance.getModel();
                                 const pos = this.editorInstance.getPosition();
                                 this.editorInstance.executeEdits('snippet', [{
                                     range: new monaco.Range(pos.lineNumber, pos.column, pos.lineNumber, pos.column),
                                     text: snippet,
                                 }]);
                                 this.editorInstance.focus();
                                 @this.set('sql', this.editorInstance.getValue(), false);
                             } else {
                                 const ta = this.$refs.fallback;
                                 ta.value += (ta.value.endsWith('\n') || ta.value === '' ? '' : ' ') + snippet;
                                 @this.set('sql', ta.value, false);
                                 ta.focus();
                             }
                         },
                         init() {
                             const textarea = this.$refs.fallback;
                             const container = this.$refs.monaco;
                             const bootMonaco = () => {
                                 if (typeof require === 'undefined') return;
                                 require.config({ paths: { vs: 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.47.0/min/vs' } });
                                 require(['vs/editor/editor.main'], () => {
                                     textarea.classList.add('hidden');
                                     container.classList.remove('hidden');
                                     const editor = monaco.editor.create(container, {
                                         value: @this.get('sql'),
                                         language: 'sql',
                                         theme: 'vs-dark',
                                         minimap: { enabled: false },
                                         fontSize: 14,
                                         lineNumbers: 'on',
                                         automaticLayout: true,
                                         scrollBeyondLastLine: false,
                                         padding: { top: 12, bottom: 12 },
                                     });
                                     this.editorInstance = editor;
                                     editor.onDidChangeModelContent(() => {
                                         @this.set('sql', editor.getValue(), false);
                                     });
                                     editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.Enter, () => {
                                         @this.set('sql', editor.getValue(), false);
                                         @this.call('executeSql');
                                     });
                                 });
                             };

                             if (typeof require !== 'undefined') {
                                 bootMonaco();
                                 return;
                             }

                             const s = document.createElement('script');
                             s.src = 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.47.0/min/vs/loader.min.js';
                             s.onload = bootMonaco;
                             document.head.appendChild(s);
                         }
                     }">
                    <!-- Quick SQL Helper Chips -->
                    <div class="mb-2.5 flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 font-mono text-[10px] uppercase tracking-wider text-slate-400">Quick Insert:</span>
                        @foreach(['SELECT ', 'FROM ', 'WHERE ', 'JOIN ', 'GROUP BY ', 'ORDER BY ', 'LIMIT 5'] as $chip)
                            <button type="button"
                                    @click="insertSnippet('{{ $chip }}')"
                                    class="rounded-lg border border-slate-700/80 bg-slate-950/80 px-2 py-0.5 font-mono text-[11px] text-cyan-300 hover:border-cyan-400/50 hover:bg-cyan-500/15 transition">
                                {{ trim($chip) }}
                            </button>
                        @endforeach
                    </div>

                    <div x-ref="monaco" class="hidden h-64 w-full overflow-hidden rounded-xl border border-slate-800"></div>
                    <textarea x-ref="fallback"
                              wire:model="sql"
                              @keydown.ctrl.enter.prevent="$wire.executeSql()"
                              @keydown.meta.enter.prevent="$wire.executeSql()"
                              rows="10"
                              spellcheck="false"
                              class="w-full rounded-xl border border-slate-800 bg-slate-950 p-4 font-mono text-sm text-cyan-100 focus:border-cyan-500 focus:outline-none"></textarea>
                </div>
            </div>

            <!-- Livewire Sci-Fi Execution Loader -->
            <div wire:loading.flex wire:target="executeSql,resetSandbox,previewTable"
                 class="{{ $panelClass }} items-center justify-between gap-4 rounded-2xl p-4">
                <div class="flex items-center gap-3.5">
                    <div class="relative flex h-9 w-9 shrink-0 items-center justify-center">
                        <div class="cyber-ring-outer absolute inset-0 rounded-full border-2 border-transparent border-t-cyan-400 border-r-indigo-500"></div>
                        <div class="cyber-ring-inner absolute inset-1.5 rounded-full border-2 border-transparent border-b-amber-400"></div>
                    </div>
                    <div>
                        <div class="font-mono text-xs font-bold uppercase tracking-widest text-cyan-300">Processing Live Database Operation</div>
                        <div class="text-xs text-slate-400">Running SQL inside your isolated sandbox container...</div>
                    </div>
                </div>
                <div class="hidden sm:block h-1.5 w-36 overflow-hidden rounded-full bg-slate-800">
                    <div class="cyber-scan-bar h-full w-1/2 rounded-full bg-gradient-to-r from-cyan-400 to-indigo-500"></div>
                </div>
            </div>

            <!-- Grading Feedback Banner -->
            @if($feedbackMessage !== null)
                <div wire:loading.remove wire:target="executeSql,resetSandbox,previewTable"
                     class="rounded-2xl border p-4 backdrop-blur-md {{ $lastPassed === true ? 'border-emerald-400/45 bg-emerald-950/40 text-emerald-100 shadow-[0_0_25px_rgba(16,185,129,0.2)]' : ($lastPassed === false ? 'border-rose-500/45 bg-rose-950/40 text-rose-100' : 'border-cyan-400/40 bg-cyan-950/30 text-cyan-100') }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="font-bold text-sm">
                            @if($lastPassed === true)
                                ✓ Mission Completed!
                            @elseif($lastPassed === false)
                                ✕ Not Quite Right
                            @else
                                ℹ Sandbox Telemetry
                            @endif
                        </div>
                        <div class="flex items-center gap-2.5">
                            @if($xpEarnedThisRun > 0)
                                <span class="rounded-full bg-emerald-500/25 px-3 py-0.5 font-mono text-xs font-bold text-emerald-300">
                                    +{{ $xpEarnedThisRun }} XP Awarded
                                </span>
                            @endif
                            @if($lastPassed === true && $nextMission)
                                <a href="{{ route('missions.show', $nextMission->slug) }}" data-dq-nav
                                   class="rounded-xl bg-emerald-500 px-3.5 py-1.5 text-xs font-extrabold uppercase tracking-wider text-slate-950 hover:bg-emerald-400 transition">
                                    Next Mission →
                                </a>
                            @endif
                        </div>
                    </div>
                    <p class="mt-1.5 text-sm opacity-90">{{ $feedbackMessage }}</p>

                    @if(!empty($newlyUnlockedAchievements))
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach($newlyUnlockedAchievements as $badgeText)
                                <span class="rounded-lg border border-amber-400/45 bg-amber-500/20 px-2.5 py-1 text-xs font-bold text-amber-200">
                                    ★ Achievement Unlocked: {{ $badgeText }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <!-- Live Result Set Table -->
            <div class="{{ $panelClass }} rounded-2xl p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
                    <span class="font-mono font-bold uppercase tracking-widest text-slate-200">Live Query Output</span>
                    <div class="flex items-center gap-3 font-mono">
                        <span class="rounded bg-slate-950/80 px-2 py-0.5 text-cyan-300">{{ $engine }}</span>
                        @if($executionMs > 0)
                            <span>{{ $executionMs }} ms</span>
                            <span>{{ $rowCount }} row(s)</span>
                        @endif
                    </div>
                </div>

                @if($errorMessage)
                    <pre class="overflow-x-auto rounded-xl border border-rose-500/35 bg-rose-950/30 p-3.5 font-mono text-xs text-rose-200">{{ $errorMessage }}</pre>
                @elseif(!empty($columns))
                    <div class="overflow-x-auto rounded-xl border border-slate-800/90">
                        <table class="w-full text-left font-mono text-xs">
                            <thead class="bg-slate-950/90 text-cyan-300">
                                <tr>
                                    @foreach($columns as $col)
                                        <th class="border-b border-slate-800 px-3.5 py-2.5">{{ $col }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/70 bg-slate-950/50">
                                @forelse($rows as $row)
                                    <tr class="hover:bg-cyan-500/5">
                                        @foreach($row as $val)
                                            <td class="px-3.5 py-2 text-slate-200">{{ $val === null ? 'NULL' : $val }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($columns) }}" class="px-3.5 py-5 text-center text-slate-500">
                                            Query returned 0 rows.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @elseif($affectedRows > 0)
                    <p class="font-mono text-xs text-emerald-300">Statement executed successfully. {{ $affectedRows }} row(s) affected.</p>
                @else
                    <p class="text-xs text-slate-400">Click <strong>Execute Query</strong> (or press <kbd class="rounded border border-slate-700 bg-slate-900 px-1.5 py-0.5 font-mono text-[10px]">Ctrl+Enter</kbd>) to run your SQL against the isolated sandbox database.</p>
                @endif
            </div>
        </div>
    </div>
</div>
