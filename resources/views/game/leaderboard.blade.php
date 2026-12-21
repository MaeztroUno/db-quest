@extends('layouts.app', ['title' => 'Leaderboard — DB Quest'])

@section('content')
<div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">Global Engineer Leaderboard</h1>
            <p class="text-sm text-slate-400">Ranked by Experience Points (XP) earned from verified live database missions.</p>
        </div>
        <a href="{{ route('worlds.index') }}" class="rounded-xl border border-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-200 hover:bg-slate-800 transition">
            Back to World Map
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-slate-800 text-xs uppercase tracking-wider text-slate-400">
                    <th class="py-3 pr-4">Rank</th>
                    <th class="py-3 pr-4">Engineer</th>
                    <th class="py-3 pr-4">Title</th>
                    <th class="py-3 pr-4">Level</th>
                    <th class="py-3 pr-4">Missions Cleared</th>
                    <th class="py-3 text-right">XP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
                @forelse($players as $idx => $player)
                    <tr class="hover:bg-slate-800/30">
                        <td class="py-3 pr-4 font-mono font-bold {{ $idx < 3 ? 'text-amber-300' : 'text-slate-400' }}">#{{ $idx + 1 }}</td>
                        <td class="py-3 pr-4 font-semibold text-white">{{ $player->name }}</td>
                        <td class="py-3 pr-4 text-xs text-slate-300">{{ $player->title }}</td>
                        <td class="py-3 pr-4 font-mono text-cyan-300">LVL {{ $player->level }}</td>
                        <td class="py-3 pr-4 font-mono text-emerald-300">{{ $player->passed_count }}</td>
                        <td class="py-3 text-right font-mono font-bold text-amber-300">{{ number_format($player->xp) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-6 text-center text-slate-500">No student engineers ranked yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
