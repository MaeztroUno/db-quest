@extends('layouts.app', ['title' => 'Super Admin Monitor — DB Quest'])

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <span class="font-mono text-xs font-bold uppercase tracking-widest text-amber-300">👑 Super Admin Telemetry</span>
        <h1 class="text-2xl font-extrabold text-white">System Users, SUCs &amp; Usage Frequency</h1>
    </div>
    <a href="{{ route('instructor.index') }}" class="hud-panel rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-200 hover:border-cyan-400/50 transition">
        🛠️ Instructor HQ
    </a>
</div>

<!-- Exact User Counts & Usage Frequency KPIs -->
<div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-extrabold text-white">{{ number_format($counts['total_users']) }}</div>
        <div class="text-[11px] uppercase tracking-wider text-slate-400">Exact Total Users</div>
    </div>
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-extrabold text-cyan-300">{{ number_format($counts['students']) }}</div>
        <div class="text-[11px] uppercase tracking-wider text-slate-400">Students</div>
    </div>
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-extrabold text-indigo-300">{{ number_format($counts['faculty']) }}</div>
        <div class="text-[11px] uppercase tracking-wider text-slate-400">Faculty / Instructors</div>
    </div>
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-extrabold text-emerald-300">{{ number_format($counts['active_today']) }}</div>
        <div class="text-[11px] uppercase tracking-wider text-slate-400">Active Today</div>
    </div>
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-extrabold text-amber-300">{{ number_format($counts['total_logins']) }}</div>
        <div class="text-[11px] uppercase tracking-wider text-slate-400">Total Sign-Ins</div>
    </div>
    <div class="hud-panel rounded-2xl p-4">
        <div class="font-mono text-2xl font-extrabold text-rose-300">{{ number_format($counts['mission_attempts'] + $counts['showdown_submissions']) }}</div>
        <div class="text-[11px] uppercase tracking-wider text-slate-400">Total SQL Runs</div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-12">
    <!-- SUC / Institution Breakdown -->
    <div class="hud-panel rounded-2xl p-5 lg:col-span-4">
        <h2 class="font-mono text-xs font-bold uppercase tracking-widest text-cyan-300">Users by SUC / Institution</h2>
        <div class="mt-4 space-y-2.5">
            @foreach($sucBreakdown as $row)
                <div class="rounded-xl border border-slate-800 bg-slate-950/75 p-3 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-white">{{ $row->suc }}</span>
                        <span class="rounded-full bg-cyan-500/20 px-2 py-0.5 font-mono font-bold text-cyan-300">{{ $row->total_users }}</span>
                    </div>
                    <div class="mt-1 flex items-center gap-3 font-mono text-[11px] text-slate-400">
                        <span>Students: {{ $row->students }}</span>
                        <span>Faculty: {{ $row->faculty }}</span>
                        <span>Logins: {{ $row->logins }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Per-User Usage Frequency Table -->
    <div class="hud-panel rounded-2xl p-5 lg:col-span-8">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-mono text-xs font-bold uppercase tracking-widest text-amber-300">Usage Frequency (Students &amp; Faculty)</h2>

            <form method="GET" action="{{ route('superadmin.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="role" class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs text-white">
                    <option value="all" @selected($roleFilter === 'all')>All Roles</option>
                    <option value="student" @selected($roleFilter === 'student')>Students Only</option>
                    <option value="instructor" @selected($roleFilter === 'instructor')>Faculty Only</option>
                    <option value="super_admin" @selected($roleFilter === 'super_admin')>Super Admins</option>
                </select>
                <input type="text" name="suc" value="{{ $sucFilter }}" placeholder="Filter SUC..."
                       class="w-36 rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs text-white">
                <button type="submit" class="rounded-xl bg-cyan-500 px-3 py-1.5 text-xs font-bold text-slate-950 hover:bg-cyan-400 transition">
                    Filter
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 font-mono text-[11px] uppercase tracking-wider text-slate-400">
                        <th class="py-2.5 pr-3">User</th>
                        <th class="py-2.5 pr-3">Role</th>
                        <th class="py-2.5 pr-3">SUC / Institution</th>
                        <th class="py-2.5 pr-3 text-right">Logins</th>
                        <th class="py-2.5 pr-3 text-right">SQL Runs</th>
                        <th class="py-2.5 text-right">Last Active</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/70">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-800/30">
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-white">{{ $u->name }}</div>
                                <div class="font-mono text-[10px] text-slate-400">{{ $u->email }}</div>
                            </td>
                            <td class="py-2.5 pr-3">
                                <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold uppercase {{ $u->role === 'super_admin' ? 'bg-amber-500/20 text-amber-300' : ($u->role === 'instructor' ? 'bg-indigo-500/20 text-indigo-300' : 'bg-cyan-500/20 text-cyan-300') }}">
                                    {{ $u->role === 'instructor' ? 'faculty' : $u->role }}
                                </span>
                            </td>
                            <td class="py-2.5 pr-3 text-slate-300">{{ $u->suc_name ?: '—' }}</td>
                            <td class="py-2.5 pr-3 text-right font-mono font-bold text-amber-300">{{ $u->login_count }}</td>
                            <td class="py-2.5 pr-3 text-right font-mono text-emerald-300">
                                {{ $u->attempts_count }} <span class="text-slate-500">({{ $u->passed_attempts_count }}✓)</span>
                            </td>
                            <td class="py-2.5 text-right font-mono text-[11px] text-slate-400">
                                {{ $u->last_active_at ? $u->last_active_at->diffForHumans() : 'Never' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-500">No users match the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
