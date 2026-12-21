@extends('layouts.app', ['title' => 'Sections &amp; Showdown Arena — DB Quest'])

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <span class="font-mono text-xs font-bold uppercase tracking-widest text-cyan-400">Multiplayer &amp; Classrooms</span>
        <h1 class="text-2xl font-extrabold text-white">Sections, Groups &amp; Battle Arena</h1>
    </div>
    <a href="{{ route('worlds.index') }}" data-dq-nav class="hud-panel rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-200 hover:border-cyan-400/50 transition">
        ← Worlds
    </a>
</div>

@if(session('status'))
    <div class="mb-5 rounded-xl border border-emerald-500/40 bg-emerald-950/35 p-3.5 text-sm text-emerald-200">
        {{ session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-5 rounded-xl border border-rose-500/40 bg-rose-950/35 p-3.5 text-sm text-rose-200">
        {{ $errors->first() }}
    </div>
@endif

<!-- Join Section / Enter Room Code -->
<div class="mb-8 grid gap-5 md:grid-cols-2">
    <form method="POST" action="{{ route('sections.join') }}" class="hud-panel rounded-2xl p-5">
        @csrf
        <span class="font-mono text-[11px] font-bold uppercase tracking-widest text-cyan-400">Step 1 · Class Enrollment</span>
        <h2 class="mt-1 text-base font-bold text-white">Join Instructor Section</h2>
        <p class="mt-1 text-xs text-slate-400">Select your instructor's section from the list. Your instructor will verify and approve your request.</p>
        <div class="mt-4 flex gap-2.5">
            <select name="code" required @disabled($availableSections->isEmpty())
                    class="w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2.5 text-xs text-white focus:border-cyan-400 focus:outline-none disabled:opacity-60">
                @if($availableSections->isEmpty())
                    <option value="">No new sections available to join</option>
                @else
                    <option value="">Select a Section...</option>
                    @foreach($availableSections as $sec)
                        <option value="{{ $sec->code }}">
                            {{ $sec->code }} — {{ $sec->name }} ({{ $sec->instructor->name }})
                        </option>
                    @endforeach
                @endif
            </select>
            <button type="submit" @disabled($availableSections->isEmpty())
                    class="shrink-0 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-white hover:from-cyan-400 hover:to-indigo-500 transition disabled:opacity-50">
                Request Join
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('showdown.enter') }}" class="hud-panel rounded-2xl p-5">
        @csrf
        <span class="font-mono text-[11px] font-bold uppercase tracking-widest text-amber-400">Step 3 · Live Competition</span>
        <h2 class="mt-1 text-base font-bold text-white">Enter Showdown Room Code</h2>
        <p class="mt-1 text-xs text-slate-400">Once approved in a section and assigned to a group, enter the live Battle Arena room code.</p>
        <div class="mt-4 flex gap-2.5">
            <input type="text" name="room_code" required placeholder="e.g. ARENA-101"
                   class="w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2.5 font-mono text-xs uppercase text-white focus:border-amber-400 focus:outline-none">
            <button type="submit" class="shrink-0 rounded-xl bg-gradient-to-r from-amber-500 to-rose-600 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-white hover:from-amber-400 hover:to-rose-500 transition">
                ⚔️ Enter Arena
            </button>
        </div>
    </form>
</div>

<!-- My Sections & Groups -->
<div class="space-y-6">
    @forelse($memberships as $membership)
        @php $section = $membership->section; @endphp
        <div class="hud-panel rounded-3xl p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800 pb-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="font-mono text-xs font-bold uppercase tracking-widest text-cyan-400">{{ $section->code }}</span>
                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold uppercase {{ $membership->status === 'approved' ? 'bg-emerald-500/20 text-emerald-300' : ($membership->status === 'pending' ? 'bg-amber-500/20 text-amber-300' : 'bg-rose-500/20 text-rose-300') }}">
                            {{ $membership->status }}
                        </span>
                    </div>
                    <h2 class="mt-1 text-xl font-extrabold text-white">{{ $section->name }}</h2>
                    <p class="text-xs text-slate-400">Instructor: {{ $section->instructor->name }}</p>
                </div>

                @if($membership->group)
                    <div class="rounded-2xl border border-emerald-400/40 bg-emerald-500/15 px-4 py-2 text-right">
                        <span class="block font-mono text-[10px] uppercase tracking-wider text-emerald-300">Your Group (1:1)</span>
                        <span class="text-sm font-extrabold text-white">🛡️ {{ $membership->group->name }}</span>
                    </div>
                @endif
            </div>

            @if($membership->status === 'pending')
                <p class="mt-4 text-xs text-amber-300">⏳ Awaiting verification from {{ $section->instructor->name }}. Once approved, you can join a group and enter Showdown rooms.</p>
            @elseif($membership->status === 'rejected')
                <p class="mt-4 text-xs text-rose-300">✕ Your join request for this section was declined by the instructor.</p>
            @else
                <!-- Step 2: Join a Group (if not in one yet) -->
                @if(! $membership->group)
                    <div class="mt-5">
                        <h3 class="font-mono text-xs font-bold uppercase tracking-wider text-cyan-300">Step 2 · Select Your Group (1 per section)</h3>
                        @if($section->groups->isEmpty())
                            <p class="mt-2 text-xs text-slate-400">Your instructor has not created groups in this section yet.</p>
                        @else
                            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                @foreach($section->groups as $group)
                                    <form method="POST" action="{{ route('sections.groups.join', $section) }}"
                                          class="flex items-center justify-between rounded-2xl border border-slate-800 bg-slate-950/80 p-3.5">
                                        @csrf
                                        <input type="hidden" name="section_group_id" value="{{ $group->id }}">
                                        <div>
                                            <div class="font-bold text-sm text-white">{{ $group->name }}</div>
                                            <div class="font-mono text-[11px] text-slate-400">{{ $group->memberships_count }}/{{ $group->max_members }} members</div>
                                        </div>
                                        <button type="submit" class="rounded-xl border border-cyan-400/40 bg-cyan-500/15 px-3 py-1.5 text-xs font-bold text-cyan-200 hover:bg-cyan-500/25 transition">
                                            Join
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Active Showdown Rooms for this Section -->
                <div class="mt-6">
                    <h3 class="font-mono text-xs font-bold uppercase tracking-wider text-amber-300">Live Showdown Arenas</h3>
                    @if($section->showdownRooms->isEmpty())
                        <p class="mt-2 text-xs text-slate-400">No active Showdown rooms in this section right now.</p>
                    @else
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach($section->showdownRooms as $room)
                                <div class="flex items-center justify-between rounded-2xl border border-amber-500/35 bg-amber-950/20 p-4">
                                    <div>
                                        <span class="font-mono text-[11px] font-bold uppercase text-amber-300">{{ $room->room_code }} · {{ strtoupper($room->status) }}</span>
                                        <div class="font-bold text-white">{{ $room->title }}</div>
                                        <div class="text-xs text-slate-400">Challenge: {{ $room->mission->code }} ({{ $room->mission->title }})</div>
                                    </div>
                                    <a href="{{ route('showdown.show', $room->room_code) }}" data-dq-nav
                                       class="rounded-xl bg-gradient-to-r from-amber-500 to-rose-600 px-3.5 py-2 text-xs font-extrabold uppercase text-white hover:from-amber-400 hover:to-rose-500 transition">
                                        ⚔️ Enter
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <div class="hud-panel rounded-2xl p-8 text-center text-sm text-slate-400">
            You haven't joined any instructor section yet. Enter a Section Code above to get started!
        </div>
    @endforelse
</div>
@endsection
