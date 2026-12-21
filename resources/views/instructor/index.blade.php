@extends('layouts.app', ['title' => 'Instructor HQ — DB Quest'])

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <span class="font-mono text-xs font-bold uppercase tracking-widest text-indigo-400">Instructor Command Center</span>
        <h1 class="text-2xl font-extrabold text-white">Sections, Groups, Showdown &amp; Missions</h1>
    </div>
    <a href="{{ route('worlds.index') }}" data-dq-nav class="hud-panel rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-200 hover:border-cyan-400/50 transition">
        🗺️ Student Map
    </a>
</div>

@if(session('status'))
    <div class="mb-6 rounded-xl border border-emerald-500/40 bg-emerald-950/35 p-3.5 text-sm text-emerald-200">
        {{ session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-6 rounded-xl border border-rose-500/40 bg-rose-950/35 p-3.5 text-sm text-rose-200">
        {{ $errors->first() }}
    </div>
@endif

<!-- Class Metrics -->
<div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-bold text-cyan-300">{{ $sections->count() }}</div>
        <div class="text-xs uppercase tracking-wider text-slate-400">My Sections</div>
    </div>
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-bold text-indigo-300">{{ $stats['missions'] }}</div>
        <div class="text-xs uppercase tracking-wider text-slate-400">Missions</div>
    </div>
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-bold text-amber-300">{{ $stats['attempts'] }}</div>
        <div class="text-xs uppercase tracking-wider text-slate-400">SQL Submissions</div>
    </div>
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-bold text-emerald-300">
            {{ $stats['attempts'] > 0 ? round(($stats['passed'] / $stats['attempts']) * 100) : 0 }}%
        </div>
        <div class="text-xs uppercase tracking-wider text-slate-400">Pass Rate</div>
    </div>
</div>

<!-- Multi-Instructor Section, Group & Showdown Management -->
<section class="mb-8 grid gap-6 lg:grid-cols-12">
    <div class="space-y-6 lg:col-span-5">
        <!-- Create Section -->
        <form method="POST" action="{{ route('instructor.sections.store') }}" class="hud-panel rounded-2xl p-5">
            @csrf
            <h2 class="text-base font-bold text-white">1. Create Your Section</h2>
            <p class="mt-0.5 text-xs text-slate-400">Each instructor manages their own sections and student approvals.</p>
            <div class="mt-3 space-y-3">
                <input type="text" name="name" required placeholder="Section Name (e.g. BSIT 2A — DBMS)"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2 text-xs text-white">
                <input type="text" name="code" placeholder="Optional Join Code (e.g. BSIT-2A)"
                       class="w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2 font-mono text-xs uppercase text-white">
                <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-white">
                    + Create Section
                </button>
            </div>
        </form>

        <!-- Launch Multiplayer Showdown Room -->
        <form method="POST" action="{{ route('instructor.showdown.store') }}" class="hud-panel rounded-2xl p-5">
            @csrf
            <h2 class="text-base font-bold text-white">2. Launch Multiplayer Showdown</h2>
            <p class="mt-0.5 text-xs text-slate-400">Select multiple missions with per-mission time limits. Points are scored after each round timer ends.</p>
            <div class="mt-3 space-y-3">
                <select name="section_id" required class="w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3 py-2 text-xs text-white">
                    <option value="">Select Your Section...</option>
                    @foreach($sections as $sec)
                        <option value="{{ $sec->id }}">{{ $sec->code }} — {{ $sec->name }}</option>
                    @endforeach
                </select>

                <div class="grid grid-cols-2 gap-2.5">
                    <input type="text" name="title" required placeholder="Arena Title (e.g. Midterm Showdown)"
                           class="rounded-xl border border-slate-700 bg-slate-950/90 px-3 py-2 text-xs text-white">
                    <div class="flex items-center gap-1.5">
                        <input type="number" name="default_time_limit" value="60" min="15" max="3600" required
                               class="w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3 py-2 font-mono text-xs text-white" title="Default seconds per mission">
                        <span class="font-mono text-[10px] text-slate-400">sec</span>
                    </div>
                </div>

                <div>
                    <span class="block font-mono text-[10px] font-bold uppercase tracking-wider text-amber-300 mb-1.5">Select Missions &amp; Time Limits (seconds)</span>
                    <div class="max-h-48 space-y-1.5 overflow-y-auto rounded-xl border border-slate-800 bg-slate-950/80 p-2.5">
                        @foreach($missions as $m)
                            <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-800/80 bg-slate-900/60 px-2.5 py-1.5 text-xs">
                                <label class="flex items-center gap-2 cursor-pointer text-slate-200">
                                    <input type="checkbox" name="mission_ids[]" value="{{ $m->id }}"
                                           class="rounded border-slate-600 bg-slate-950 text-cyan-500 focus:ring-cyan-500">
                                    <span class="font-mono text-cyan-300">{{ $m->code }}</span>
                                    <span class="truncate max-w-[140px]">{{ $m->title }}</span>
                                </label>
                                <input type="number" name="time_limits[{{ $m->id }}]" value="60" min="15" max="3600"
                                       class="w-16 rounded-md border border-slate-700 bg-slate-950 px-2 py-0.5 font-mono text-[11px] text-amber-300" title="Seconds for this mission">
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-amber-500 to-rose-600 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-white">
                    ⚔️ Launch Multi-Round Showdown
                </button>
            </div>
        </form>
    </div>

    <!-- My Sections, Student Verifications, Groups & Showdown Rooms -->
    <div class="space-y-5 lg:col-span-7">
        @forelse($sections as $section)
            <div class="hud-panel rounded-2xl p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
                    <div>
                        <span class="font-mono text-xs font-bold uppercase tracking-widest text-cyan-400">Join Code: {{ $section->code }}</span>
                        <h3 class="text-lg font-extrabold text-white">{{ $section->name }}</h3>
                    </div>
                    <span class="font-mono text-xs text-slate-400">{{ $section->memberships->count() }} student(s) · {{ $section->groups->count() }} group(s)</span>
                </div>

                <!-- Groups inside Section -->
                <div class="mt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono text-[11px] font-bold uppercase tracking-wider text-emerald-300">Groups (1-to-1 per student)</span>
                        <form method="POST" action="{{ route('instructor.sections.groups.store', $section) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="name" required placeholder="New Group Name"
                                   class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1 text-xs text-white">
                            <input type="number" name="max_members" value="5" min="1" max="20"
                                   class="w-14 rounded-lg border border-slate-700 bg-slate-950 px-2 py-1 text-xs text-white">
                            <button type="submit" class="rounded-lg border border-emerald-500/40 bg-emerald-500/15 px-2.5 py-1 text-xs font-bold text-emerald-200 hover:bg-emerald-500/25">
                                + Group
                            </button>
                        </form>
                    </div>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @forelse($section->groups as $g)
                            <span class="rounded-xl border border-slate-700 bg-slate-950/80 px-3 py-1 font-mono text-xs text-slate-200">
                                🛡️ {{ $g->name }} ({{ $g->memberships_count }}/{{ $g->max_members }})
                            </span>
                        @empty
                            <span class="text-xs text-slate-500">No groups created yet.</span>
                        @endforelse
                    </div>
                </div>

                <!-- Student Verification Queue -->
                <div class="mt-4">
                    <span class="font-mono text-[11px] font-bold uppercase tracking-wider text-amber-300">Student Verification &amp; Roster</span>
                    <div class="mt-2 space-y-2">
                        @forelse($section->memberships as $m)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-800 bg-slate-950/75 px-3 py-2 text-xs">
                                <div>
                                    <span class="font-semibold text-white">{{ $m->user->name }}</span>
                                    <span class="ml-2 font-mono text-[10px] uppercase {{ $m->status === 'approved' ? 'text-emerald-300' : ($m->status === 'pending' ? 'text-amber-300' : 'text-rose-300') }}">
                                        [{{ $m->status }}]
                                    </span>
                                    @if($m->group)
                                        <span class="ml-2 text-cyan-300">· {{ $m->group->name }}</span>
                                    @endif
                                </div>
                                @if($m->status === 'pending')
                                    <div class="flex gap-1.5">
                                        <form method="POST" action="{{ route('instructor.sections.memberships.decide', [$section, $m]) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button type="submit" class="rounded-lg bg-emerald-500/20 px-2.5 py-1 text-[11px] font-bold text-emerald-300 hover:bg-emerald-500/30">
                                                ✓ Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('instructor.sections.memberships.decide', [$section, $m]) }}">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button type="submit" class="rounded-lg bg-rose-500/20 px-2.5 py-1 text-[11px] font-bold text-rose-300 hover:bg-rose-500/30">
                                                ✕ Reject
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">No students have requested to join yet. Share code <strong>{{ $section->code }}</strong>.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Showdown Rooms for this Section -->
                @if($section->showdownRooms->isNotEmpty())
                    <div class="mt-4 border-t border-slate-800 pt-3">
                        <span class="font-mono text-[11px] font-bold uppercase tracking-wider text-rose-300">Showdown Rooms</span>
                        <div class="mt-2 space-y-2">
                            @foreach($section->showdownRooms as $room)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-500/30 bg-amber-950/20 px-3 py-2 text-xs">
                                    <div>
                                        <span class="font-mono font-bold text-amber-300">{{ $room->room_code }}</span>
                                        <span class="mx-1.5 text-slate-500">·</span>
                                        <span class="font-semibold text-white">{{ $room->title }}</span>
                                        <span class="ml-2 text-slate-400">({{ $room->accepted_count }} group(s) solved · {{ strtoupper($room->status) }})</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('showdown.show', $room->room_code) }}" data-dq-nav
                                           class="rounded-lg border border-cyan-400/40 bg-cyan-500/15 px-2.5 py-1 font-bold text-cyan-200 hover:bg-cyan-500/25">
                                            👁 Live Board
                                        </a>
                                        <form method="POST" action="{{ route('instructor.showdown.toggle', $room) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg border border-slate-700 px-2.5 py-1 text-[11px] text-slate-300 hover:text-white">
                                                {{ $room->status === 'live' ? 'End' : 'Reopen' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="hud-panel rounded-2xl p-6 text-center text-sm text-slate-400">
                Create your first Section on the left to start enrolling students, forming groups, and launching Showdown battles.
            </div>
        @endforelse
    </div>
</section>

<div class="grid gap-6 lg:grid-cols-12">
    <!-- Create Mission Form -->
    <div class="hud-panel rounded-2xl p-6 lg:col-span-5">
        <h2 class="text-lg font-bold text-white">Create Custom Mission</h2>
        <p class="mt-1 text-xs text-slate-400">Define a real SQLite sandbox schema and grading rule.</p>

        <form method="POST" action="{{ route('instructor.missions.store') }}" class="mt-4 space-y-3.5 text-sm">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-400">World</label>
                    <select name="world_id" class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                        @foreach($worlds as $w)
                            <option value="{{ $w->id }}">W{{ $w->number }}: {{ $w->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-400">Code</label>
                    <input type="text" name="code" value="{{ old('code', 'MISSION 08') }}" required
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400">Title</label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Find Unenrolled Students"
                       class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-400">Difficulty</label>
                    <select name="difficulty" class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-2.5 py-2 text-xs text-white">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                        <option value="boss">Boss Battle</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-400">Mode</label>
                    <select name="mode" class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-2.5 py-2 text-xs text-white">
                        <option value="adventure">Adventure</option>
                        <option value="arena">SQL Arena</option>
                        <option value="dba">DBA Lab</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-400">XP Reward</label>
                    <input type="number" name="xp_reward" value="{{ old('xp_reward', 150) }}" min="10" max="5000" required
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-2.5 py-2 text-xs text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400">Scenario</label>
                <textarea name="scenario" rows="2" required class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">{{ old('scenario') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400">Objective</label>
                <textarea name="objective" rows="2" required class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">{{ old('objective') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400">Seed SQL</label>
                <textarea name="seed_sql" rows="4" required class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-cyan-100">{{ old('seed_sql', "CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT);\nINSERT INTO items VALUES (1, 'Server'), (2, 'Router');") }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-400">Evaluation Type</label>
                    <select name="evaluation_type" class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-2.5 py-2 text-xs text-white">
                        <option value="result_set">Result Set (Unordered)</option>
                        <option value="ordered_result_set">Result Set (Ordered)</option>
                        <option value="state_assertion">State Assertion (DDL/DML)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-400">Expected Scalar</label>
                    <input type="text" name="expected_assertion_value" value="{{ old('expected_assertion_value', '1') }}"
                           class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-2.5 py-2 font-mono text-xs text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-400">Expected SQL / Assertion SQL</label>
                <textarea name="expected_sql" rows="2" placeholder="SELECT * FROM items;" class="mt-1 w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-cyan-100">{{ old('expected_sql') }}</textarea>
            </div>

            <button type="submit" class="w-full rounded-xl bg-gradient-to-r from-indigo-500 to-cyan-500 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:from-indigo-400 hover:to-cyan-400 transition">
                Publish Mission
            </button>
        </form>
    </div>

    <!-- Missions List & Recent Submissions -->
    <div class="space-y-6 lg:col-span-7">
        <div class="hud-panel rounded-2xl p-6">
            <h2 class="mb-4 text-lg font-bold text-white">Published Missions</h2>
            <div class="space-y-2.5">
                @foreach($missions as $m)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-800 bg-slate-950/60 px-4 py-3 text-xs">
                        <div>
                            <span class="font-mono font-bold text-cyan-400">{{ $m->code }}</span>
                            <span class="mx-1.5 text-slate-600">·</span>
                            <a href="{{ route('missions.show', $m->slug) }}" class="font-semibold text-white hover:text-cyan-300">{{ $m->title }}</a>
                            <div class="mt-0.5 text-[11px] text-slate-400">
                                W{{ $m->world->number }} · {{ $m->passed_attempts_count }}/{{ $m->attempts_count }} passed · +{{ $m->xp_reward }} XP
                            </div>
                        </div>
                        <form method="POST" action="{{ route('instructor.missions.destroy', $m) }}" data-dq-confirm="Delete mission '{{ $m->title }}' permanently?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-500/30 px-2.5 py-1 text-[11px] text-rose-300 hover:bg-rose-500/15">
                                Delete
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
