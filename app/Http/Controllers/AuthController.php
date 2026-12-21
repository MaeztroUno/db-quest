<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            /** @var User $user */
            $user = Auth::user();
            $user->increment('login_count');
            $user->update(['last_active_at' => now()]);

            return redirect()->intended(match ($user->role) {
                'super_admin' => route('superadmin.index'),
                'instructor' => route('instructor.index'),
                default => route('worlds.index'),
            });
        }

        return back()->withErrors([
            'email' => 'Invalid credentials. Try student@dbquest.test / password.',
        ])->onlyInput('email');
    }

    public function demoLogin(Request $request, string $role): RedirectResponse
    {
        $email = match ($role) {
            'super_admin' => 'superadmin@dbquest.test',
            'instructor' => 'instructor@dbquest.test',
            default => 'student@dbquest.test',
        };
        $user = User::where('email', $email)->firstOrFail();

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->increment('login_count');
        $user->update(['last_active_at' => now()]);

        return redirect()->route(match ($user->role) {
            'super_admin' => 'superadmin.index',
            'instructor' => 'instructor.index',
            default => 'worlds.index',
        });
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['required', 'in:student,instructor'],
            'suc_name' => ['required', 'string', 'max:180'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'suc_name' => trim($data['suc_name']),
            'login_count' => 1,
            'last_active_at' => now(),
            'title' => $data['role'] === 'instructor' ? 'Guild Instructor' : 'Apprentice Querier',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->isInstructor() ? 'instructor.index' : 'worlds.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
