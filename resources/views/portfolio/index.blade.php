@extends('layouts.app', ['title' => 'Developer &amp; Projects — DB Quest'])

@section('content')
<!-- Developer Hero Profile Card -->
<section class="relative mb-8 overflow-hidden rounded-3xl border border-cyan-400/35 shadow-[0_25px_70px_-15px_rgba(6,182,212,0.35)]">
    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('/images/bg-command-center.jpg');"></div>
    <div class="absolute inset-0 bg-gradient-to-r from-[#040814]/95 via-[#071126]/88 to-[#040814]/75"></div>

    <div class="relative z-10 flex flex-col gap-6 p-6 sm:p-10 md:flex-row md:items-center md:justify-between">
        <div class="flex items-start gap-5">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-3xl border-2 border-cyan-400/60 bg-gradient-to-br from-cyan-500/25 to-indigo-600/30 font-mono text-2xl font-extrabold text-cyan-200 shadow-[0_0_30px_rgba(6,182,212,0.35)]">
                IT
            </div>
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-cyan-400/40 bg-cyan-500/15 px-3 py-1 font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-cyan-300">
                    👨‍💻 Lead Developer &amp; Architect
                </span>
                <h1 class="mt-2.5 text-2xl sm:text-3xl font-extrabold text-white">Isagani Tabangay</h1>
                <p class="mt-1 text-sm font-medium text-cyan-200/90">
                    Database Engineer · Full-Stack Laravel &amp; Systems Developer
                </p>
                <p class="mt-2.5 max-w-2xl text-xs sm:text-sm leading-relaxed text-slate-300">
                    Creator of <strong class="text-white">DB Quest</strong> — building gamified, real-database learning platforms, enterprise web applications, and developer tools. Browse and download my open project archives below.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2.5 md:flex-col md:items-end">
            <div class="hud-panel rounded-2xl px-4 py-2.5 text-center">
                <div class="font-mono text-xl font-extrabold text-cyan-300">{{ $projects->count() }}</div>
                <div class="text-[10px] font-mono uppercase tracking-widest text-slate-400">Published Projects</div>
            </div>
            <div class="hud-panel rounded-2xl px-4 py-2.5 text-center">
                <div class="font-mono text-xl font-extrabold text-emerald-300">{{ number_format($projects->sum('download_count')) }}</div>
                <div class="text-[10px] font-mono uppercase tracking-widest text-slate-400">Total Downloads</div>
            </div>
        </div>
    </div>
</section>

<!-- Projects Grid -->
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <span class="font-mono text-[11px] font-bold uppercase tracking-[0.2em] text-cyan-400">Project Vault</span>
        <h2 class="text-xl sm:text-2xl font-extrabold text-white">Downloadable Projects (.ZIP)</h2>
    </div>
    <a href="{{ route('home') }}" class="hud-panel rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-200 hover:border-cyan-400/50 transition">
        ← Back to DB Quest
    </a>
</div>

<div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
    @forelse($projects as $project)
        <article class="hud-panel flex flex-col justify-between rounded-2xl p-6 transition hover:border-cyan-400/50">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="rounded-full border border-cyan-500/30 bg-cyan-500/10 px-2.5 py-0.5 font-mono text-[10px] font-bold uppercase text-cyan-300">
                        📦 .ZIP Archive
                    </span>
                    <span class="font-mono text-[11px] text-slate-400">{{ $project->formattedSize() }}</span>
                </div>

                <h3 class="mt-3 text-lg font-extrabold text-white">{{ $project->title }}</h3>
                <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-300">{{ $project->description }}</p>

                @if($project->tech_stack)
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach(array_map('trim', explode(',', $project->tech_stack)) as $tech)
                            @if($tech !== '')
                                <span class="rounded-lg border border-slate-700/80 bg-slate-950/80 px-2 py-0.5 font-mono text-[10px] text-cyan-200">
                                    {{ $tech }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-5 flex items-center justify-between border-t border-slate-800/80 pt-4">
                <span class="font-mono text-[11px] text-slate-400">
                    ⬇ {{ number_format($project->download_count) }} downloads
                </span>

                <a href="{{ route('developer.projects.download', $project->slug) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-white shadow-[0_0_20px_rgba(6,182,212,0.35)] hover:from-cyan-400 hover:to-indigo-500 transition">
                    <span>⬇ Download .ZIP</span>
                </a>
            </div>
        </article>
    @empty
        <div class="hud-panel col-span-full rounded-2xl p-10 text-center">
            <div class="text-3xl">📦</div>
            <h3 class="mt-2 text-base font-bold text-white">No Projects Uploaded Yet</h3>
            <p class="mt-1 text-xs text-slate-400">The developer can upload `.zip` project archives from the Super Admin dashboard.</p>
        </div>
    @endforelse
</div>
@endsection
