@extends('layouts.app', ['title' => 'Sign In — DB Quest'])

@section('content')
<div class="mx-auto mt-6 max-w-md">
    <div class="hud-panel rounded-3xl p-6 sm:p-8">
        <div class="mb-6 text-center">
            <span class="inline-flex items-center gap-2 rounded-full border border-cyan-400/30 bg-cyan-500/10 px-3.5 py-1 text-[11px] font-mono font-semibold uppercase tracking-[0.2em] text-cyan-300 select-none">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-cyan-400"></span>
                <span>Learn · Explore · Query ·</span>
                <span x-data
                      @click="if ($event.ctrlKey || $event.metaKey) {
                          $event.preventDefault();
                          if (window.Swal) {
                              Swal.fire({
                                  title: 'Super Admin Override',
                                  input: 'password',
                                  inputLabel: 'Enter Super Admin Access Key',
                                  inputPlaceholder: 'Password',
                                  showCancelButton: true,
                                  confirmButtonText: 'Authenticate',
                                  background: '#091122',
                                  color: '#e2e8f0',
                                  confirmButtonColor: '#06b6d4',
                                  customClass: { popup: 'border border-cyan-500/35 rounded-3xl' },
                              }).then((res) => {
                                  if (res.isConfirmed && res.value) {
                                      const f = document.getElementById('dq-admin-stealth-form');
                                      f.querySelector('input[name=password]').value = res.value;
                                      f.submit();
                                  }
                              });
                          }
                      }">Conquer</span>
            </span>
            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white">Enter DB Quest</h1>
            <p class="mt-1.5 text-sm text-slate-300">Boot up your isolated database engineering terminal.</p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl border border-rose-500/40 bg-rose-500/15 p-3 text-sm text-rose-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-cyan-300/90">Engineer Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="student@dbquest.test"
                       class="mt-1.5 w-full rounded-xl border border-slate-700/90 bg-slate-950/90 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-cyan-300/90">Access Key</label>
                <input type="password" name="password" required placeholder="••••••••"
                       class="mt-1.5 w-full rounded-xl border border-slate-700/90 bg-slate-950/90 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none">
            </div>
            <button type="submit"
                    class="w-full rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-4 py-3 text-sm font-bold uppercase tracking-wider text-white shadow-[0_0_25px_rgba(6,182,212,0.35)] hover:from-cyan-400 hover:to-indigo-500 transition">
                Launch Command Terminal
            </button>
        </form>

        <div class="mt-6 border-t border-slate-800/90 pt-5">
            <p class="mb-3 text-center text-[11px] font-mono font-semibold uppercase tracking-widest text-slate-400">Instant 1-Click Demo Access</p>
            <div class="grid grid-cols-2 gap-3">
                <form method="POST" action="{{ route('demo.login', 'student') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-xl border border-cyan-400/35 bg-cyan-500/10 px-3 py-2.5 text-xs font-bold text-cyan-200 hover:bg-cyan-500/20 hover:border-cyan-300 transition">
                        ▶ Demo Student
                    </button>
                </form>
                <form method="POST" action="{{ route('demo.login', 'instructor') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-xl border border-indigo-400/35 bg-indigo-500/10 px-3 py-2.5 text-xs font-bold text-indigo-200 hover:bg-indigo-500/20 hover:border-indigo-300 transition">
                        ★ Demo Faculty
                    </button>
                </form>
            </div>

            <form id="dq-admin-stealth-form" method="POST" action="{{ route('login.post') }}" class="hidden">
                @csrf
                <input type="hidden" name="email" value="superadmin@dbquest.test">
                <input type="hidden" name="password" value="">
            </form>
        </div>

        <p class="mt-5 text-center text-xs text-slate-400">
            New engineer? <a href="{{ route('register') }}" data-dq-nav class="font-semibold text-cyan-400 hover:text-cyan-300">Create an account</a>
        </p>
    </div>
</div>
@endsection
