<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#06b6d4">
    <title>{{ $title ?? 'DB Quest — Learn. Explore. Query. Conquer.' }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
@php
    $bgImage = ($isBossPage ?? false) ? '/images/bg-boss-arena.jpg' : '/images/bg-command-center.jpg';
@endphp
<body class="relative min-h-screen bg-[#050914] text-slate-100 antialiased selection:bg-cyan-500/30 selection:text-cyan-200 overflow-x-hidden">
    <!-- Fixed Futuristic Background + Cyber Grid -->
    <div class="pointer-events-none fixed inset-0 -z-20 bg-cover bg-center bg-no-repeat transition-all duration-700"
         style="background-image: url('{{ $bgImage }}');"></div>
    <div class="pointer-events-none fixed inset-0 -z-10 bg-gradient-to-b from-[#040814]/80 via-[#050a18]/85 to-[#03060f]/95"></div>
    <div class="pointer-events-none fixed inset-0 -z-10 cyber-grid-overlay opacity-75"></div>

    <!-- Futuristic Page Transition / Boot Loader -->
    <div id="dq-page-loader"
         class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-[#040814]/92 backdrop-blur-md transition-opacity duration-300 opacity-0 pointer-events-none">
        <div class="relative flex h-20 w-20 items-center justify-center">
            <div class="cyber-ring-outer absolute inset-0 rounded-full border-2 border-transparent border-t-cyan-400 border-r-indigo-500"></div>
            <div class="cyber-ring-inner absolute inset-2.5 rounded-full border-2 border-transparent border-b-amber-400 border-l-cyan-300"></div>
            <div class="h-3 w-3 rounded-full bg-cyan-400 shadow-[0_0_15px_#22d3ee]"></div>
        </div>
        <p id="dq-loader-text" class="mt-4 font-mono text-xs font-bold uppercase tracking-[0.25em] text-cyan-300">
            Initializing Sandbox Telemetry...
        </p>
        <div class="mt-3 h-1 w-48 overflow-hidden rounded-full bg-slate-800">
            <div class="cyber-scan-bar h-full w-1/2 rounded-full bg-gradient-to-r from-cyan-400 via-indigo-400 to-cyan-400"></div>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b border-cyan-500/20 bg-[#050a18]/85 backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" data-dq-nav class="flex items-center gap-3 group">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-cyan-400/40 bg-gradient-to-br from-cyan-500/30 to-indigo-600/30 shadow-[0_0_20px_rgba(6,182,212,0.25)] group-hover:shadow-[0_0_25px_rgba(6,182,212,0.45)] transition">
                    <svg class="h-5 w-5 text-cyan-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                        <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                        <path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"></path>
                    </svg>
                </div>
                <div>
                    <span class="text-base font-extrabold tracking-widest text-white group-hover:text-cyan-300 transition">DB QUEST</span>
                    <span class="hidden sm:block text-[10px] font-mono uppercase tracking-[0.2em] text-cyan-400/80">Command Center · Live SQL</span>
                </div>
            </a>

            @auth
                <nav class="flex items-center gap-2 text-sm">
                    <a href="{{ route('worlds.index') }}" data-dq-nav title="World Map"
                       class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {{ request()->routeIs('worlds.index') ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-400/40 shadow-[0_0_15px_rgba(6,182,212,0.2)]' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <span>🗺️</span>
                        <span class="hidden sm:inline">Worlds</span>
                    </a>
                    <a href="{{ route('sections.index') }}" data-dq-nav title="Sections, Groups &amp; Battle Arena"
                       class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {{ request()->routeIs('sections.*', 'showdown.*') ? 'bg-amber-500/20 text-amber-300 border border-amber-400/40 shadow-[0_0_15px_rgba(245,158,11,0.2)]' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <span>⚔️</span>
                        <span class="hidden sm:inline">Arena</span>
                    </a>
                    <a href="{{ route('leaderboard') }}" data-dq-nav title="Leaderboard"
                       class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {{ request()->routeIs('leaderboard') ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-400/40 shadow-[0_0_15px_rgba(6,182,212,0.2)]' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <span>🏆</span>
                        <span class="hidden sm:inline">Ranks</span>
                    </a>
                    @if(auth()->user()->isInstructor())
                        <a href="{{ route('instructor.index') }}" data-dq-nav title="Instructor HQ"
                           class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {{ request()->routeIs('instructor.*') ? 'bg-indigo-500/25 text-indigo-300 border border-indigo-400/40' : 'text-indigo-300 hover:bg-indigo-500/15' }}">
                            <span>🛠️</span>
                            <span class="hidden sm:inline">HQ</span>
                        </a>
                    @endif
                    @if(auth()->user()->isSuperAdmin())
                        <a href="{{ route('superadmin.index') }}" data-dq-nav title="Super Admin Monitor"
                           class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {{ request()->routeIs('superadmin.*') ? 'bg-amber-500/25 text-amber-300 border border-amber-400/40' : 'text-amber-300 hover:bg-amber-500/15' }}">
                            <span>👑</span>
                            <span class="hidden sm:inline">Admin</span>
                        </a>
                    @endif
                    <a href="{{ route('developer.index') }}" data-dq-nav title="Developer &amp; Projects Portfolio"
                       class="flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {{ request()->routeIs('developer.*') ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-400/40' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <span>👨‍💻</span>
                        <span class="hidden sm:inline">Dev</span>
                    </a>

                    <div class="hidden md:flex items-center gap-2 rounded-full border border-cyan-500/25 bg-slate-950/80 px-3 py-1.5" title="Level &amp; Experience Points">
                        <span class="inline-flex h-2 w-2 animate-pulse rounded-full bg-emerald-400 shadow-[0_0_8px_#34d399]"></span>
                        <span class="font-mono text-xs font-bold text-amber-300">L{{ auth()->user()->level }}</span>
                        <span class="text-slate-600">·</span>
                        <span class="font-mono text-xs font-semibold text-cyan-300">{{ number_format(auth()->user()->xp) }} XP</span>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Logout"
                                class="rounded-xl border border-slate-700/80 bg-slate-900/60 px-2.5 py-2 text-xs font-semibold text-slate-300 hover:border-rose-500/40 hover:bg-rose-500/10 hover:text-rose-200 transition">
                            ⏻
                        </button>
                    </form>
                </nav>
            @else
                <nav class="flex items-center gap-2 text-sm">
                    <a href="{{ route('developer.index') }}" data-dq-nav title="Developer &amp; Projects Portfolio"
                       class="flex items-center gap-1.5 rounded-xl border border-slate-700/80 bg-slate-900/70 px-3.5 py-2 text-xs font-bold text-slate-200 hover:border-cyan-400/50 hover:text-white transition">
                        <span>👨‍💻</span>
                        <span class="hidden sm:inline">Developer</span>
                    </a>
                    <a href="{{ route('login') }}" data-dq-nav title="Sign In"
                       class="flex items-center gap-1.5 rounded-xl border border-cyan-500/30 bg-cyan-500/10 px-3.5 py-2 text-xs font-bold text-cyan-200 hover:bg-cyan-500/20 transition">
                        <span>🔑</span>
                        <span class="hidden sm:inline">Sign In</span>
                    </a>
                    <a href="{{ route('register') }}" data-dq-nav title="Create Account"
                       class="flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-3.5 py-2 text-xs font-bold text-white hover:from-cyan-400 hover:to-indigo-500 transition">
                        <span>✨</span>
                        <span class="hidden sm:inline">Join</span>
                    </a>
                </nav>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    @livewireScripts
    <script>
        (function () {
            window.addEventListener('pageshow', () => window.dqHideLoader && window.dqHideLoader());

            document.addEventListener('click', (e) => {
                const link = e.target.closest('a[href]');
                if (!link || e.metaKey || e.ctrlKey || e.shiftKey) return;
                const href = link.getAttribute('href') || '';
                if (href.startsWith('#') || href.includes('/download') || link.target === '_blank') return;
                if (href.startsWith('/') || href.startsWith(window.location.origin)) {
                    window.dqShowLoader && window.dqShowLoader('Loading Sector...');
                }
            });

            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (form.closest('[wire\\:id]')) return;
                if (form.dataset.dqConfirmed === '1') {
                    window.dqShowLoader && window.dqShowLoader('Transmitting Request...');
                    return;
                }
                const confirmMsg = form.dataset.dqConfirm;
                if (confirmMsg && window.Swal) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Confirm Action',
                        text: confirmMsg,
                        showCancelButton: true,
                        confirmButtonText: 'Proceed',
                        cancelButtonText: 'Cancel',
                        background: '#091122',
                        color: '#e2e8f0',
                        confirmButtonColor: '#ef4444',
                        cancelButtonColor: '#334155',
                        customClass: {
                            popup: 'border border-rose-500/40 rounded-3xl',
                        },
                    }).then((res) => {
                        if (res.isConfirmed) {
                            form.dataset.dqConfirmed = '1';
                            form.submit();
                        }
                    });
                    return;
                }
                window.dqShowLoader && window.dqShowLoader('Transmitting Request...');
            });

            // Livewire 4 event listener for SweetAlert2 notifications
            window.addEventListener('dq-alert', (event) => {
                const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
                if (window.dqNotify && detail) {
                    window.dqNotify(detail);
                }
            });

            // Flash messages & validation errors -> Loader -> SweetAlert2
            document.addEventListener('DOMContentLoaded', () => {
                @if(session('status'))
                    window.dqNotify && window.dqNotify({
                        icon: 'success',
                        title: 'System Confirmed',
                        text: @js(session('status')),
                    });
                @elseif($errors->any())
                    window.dqNotify && window.dqNotify({
                        icon: 'error',
                        title: 'Transmission Error',
                        text: @js($errors->first()),
                    });
                @endif
            });
        })();

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>
</html>
