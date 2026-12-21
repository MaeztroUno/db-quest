@extends('layouts.app', ['title' => 'Register — DB Quest'])

@section('content')
@php
    $sucGroups = config('philippine_sucs', []);
@endphp

<div class="mx-auto mt-6 max-w-lg">
    <div class="hud-panel rounded-3xl p-6 sm:p-8 shadow-2xl">
        <span class="inline-flex items-center gap-2 rounded-full border border-cyan-400/30 bg-cyan-500/10 px-3 py-1 font-mono text-[10px] font-bold uppercase tracking-[0.2em] text-cyan-300">
            Engineer Enrollment
        </span>
        <h1 class="mt-3 text-2xl font-extrabold text-white">Create Engineer Profile</h1>
        <p class="mt-1 text-sm text-slate-300">Join DB Quest and start earning XP on live databases.</p>

        @if($errors->any())
            <div class="mt-4 rounded-xl border border-rose-500/40 bg-rose-500/15 p-3 text-sm text-rose-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.post') }}"
              x-data="{
                  suc: @js(old('suc_name', '')),
                  regionFilter: '',
                  groups: @js($sucGroups)
              }"
              class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-cyan-300/90">Full Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2.5 text-sm text-white focus:border-cyan-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-cyan-300/90">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2.5 text-sm text-white focus:border-cyan-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-cyan-300/90">Role</label>
                <select name="role" class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2.5 text-sm text-white focus:border-cyan-400 focus:outline-none">
                    <option value="student" @selected(old('role') === 'student')>Student (Database Engineer)</option>
                    <option value="instructor" @selected(old('role') === 'instructor')>Faculty / Instructor (Guild Master)</option>
                </select>
            </div>

            <!-- Philippine SUC Input Field with Predefined Regional Datalist + Quick Region Picker -->
            <div>
                <div class="flex items-center justify-between gap-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-cyan-300/90">
                        SUC / University / Institution
                    </label>
                    <select x-model="regionFilter"
                            @change="if (regionFilter && groups[regionFilter]?.length) { suc = groups[regionFilter][0]; }"
                            class="rounded-lg border border-slate-700 bg-slate-950 px-2 py-1 text-[11px] text-cyan-300 focus:outline-none">
                        <option value="">Browse by Region...</option>
                        @foreach($sucGroups as $region => $list)
                            <option value="{{ $region }}">{{ $region }}</option>
                        @endforeach
                    </select>
                </div>

                <input type="text"
                       name="suc_name"
                       x-model="suc"
                       list="philippine-sucs"
                       required
                       placeholder="Type or select your SUC (e.g. Isabela State University, BSU, CSU...)"
                       class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-cyan-400 focus:outline-none">

                <datalist id="philippine-sucs">
                    @foreach($sucGroups as $region => $sucs)
                        @foreach($sucs as $suc)
                            <option value="{{ $suc }}">{{ $region }}</option>
                        @endforeach
                    @endforeach
                </datalist>

                <template x-if="regionFilter && groups[regionFilter]">
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <template x-for="item in groups[regionFilter]" :key="item">
                            <button type="button"
                                    @click="suc = item"
                                    :class="suc === item ? 'border-cyan-400 bg-cyan-500/20 text-cyan-200' : 'border-slate-800 bg-slate-950/80 text-slate-300 hover:border-cyan-500/40'"
                                    class="rounded-lg border px-2 py-1 text-[11px] transition"
                                    x-text="item"></button>
                        </template>
                    </div>
                </template>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-cyan-300/90">Password</label>
                    <input type="password" name="password" required
                           class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2.5 text-sm text-white focus:border-cyan-400 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-cyan-300/90">Confirm Password</label>
                    <input type="password" name="password_confirmation" required
                           class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950/90 px-3.5 py-2.5 text-sm text-white focus:border-cyan-400 focus:outline-none">
                </div>
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-4 py-3 text-sm font-extrabold uppercase tracking-wider text-white shadow-[0_0_25px_rgba(6,182,212,0.35)] hover:from-cyan-400 hover:to-indigo-500 transition">
                Create Account
            </button>
        </form>

        <p class="mt-5 text-center text-xs text-slate-400">
            Already enlisted? <a href="{{ route('login') }}" class="font-semibold text-cyan-400 hover:text-cyan-300">Sign in</a>
        </p>
    </div>
</div>
@endsection
