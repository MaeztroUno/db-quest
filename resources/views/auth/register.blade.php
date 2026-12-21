@extends('layouts.app', ['title' => 'Register — DB Quest'])

@section('content')
<div class="mx-auto mt-8 max-w-md">
    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 sm:p-8 shadow-2xl">
        <h1 class="text-2xl font-bold text-white">Create Engineer Profile</h1>
        <p class="mt-1 text-sm text-slate-400">Join DB Quest and start earning XP on live databases.</p>

        @if($errors->any())
            <div class="mt-4 rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 text-sm text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.post') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Full Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Role</label>
                <select name="role" class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
                    <option value="student">Student (Database Engineer)</option>
                    <option value="instructor">Instructor (Guild Master)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Password</label>
                <input type="password" name="password" required
                       class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Confirm Password</label>
                <input type="password" name="password_confirmation" required
                       class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-cyan-500 focus:outline-none">
            </div>
            <button type="submit"
                    class="w-full rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:from-cyan-400 hover:to-indigo-500 transition">
                Create Account
            </button>
        </form>
        <p class="mt-5 text-center text-xs text-slate-400">
            Already enlisted? <a href="{{ route('login') }}" class="font-semibold text-cyan-400 hover:text-cyan-300">Sign in</a>
        </p>
    </div>
</div>
@endsection
