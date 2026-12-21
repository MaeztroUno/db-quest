<?php

namespace App\Http\Controllers;

use App\Models\MissionAttempt;
use App\Models\Section;
use App\Models\ShowdownSubmission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403, 'Super Admin access required.');

        $roleFilter = $request->query('role', 'all');
        $sucFilter = trim((string) $request->query('suc', ''));

        $counts = [
            'total_users' => User::count(),
            'students' => User::where('role', 'student')->count(),
            'faculty' => User::where('role', 'instructor')->count(),
            'super_admins' => User::where('role', 'super_admin')->count(),
            'active_today' => User::where('last_active_at', '>=', now()->startOfDay())->count(),
            'active_7d' => User::where('last_active_at', '>=', now()->subDays(7))->count(),
            'total_logins' => (int) User::sum('login_count'),
            'mission_attempts' => MissionAttempt::count(),
            'showdown_submissions' => ShowdownSubmission::count(),
            'sections' => Section::count(),
        ];

        $sucBreakdown = User::query()
            ->selectRaw("COALESCE(NULLIF(suc_name, ''), 'Unspecified') as suc, COUNT(*) as total_users, SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as students, SUM(CASE WHEN role = 'instructor' THEN 1 ELSE 0 END) as faculty, COALESCE(SUM(login_count), 0) as logins")
            ->groupBy('suc')
            ->orderByDesc('total_users')
            ->get();

        $usersQuery = User::query()
            ->withCount([
                'attempts',
                'attempts as passed_attempts_count' => fn ($q) => $q->where('is_passed', true),
                'sections',
            ])
            ->orderByDesc('last_active_at')
            ->orderByDesc('login_count')
            ->orderByDesc('id');

        if (in_array($roleFilter, ['student', 'instructor', 'super_admin'], true)) {
            $usersQuery->where('role', $roleFilter);
        }

        if ($sucFilter !== '') {
            $usersQuery->where('suc_name', 'like', "%{$sucFilter}%");
        }

        $users = $usersQuery->limit(100)->get();

        return view('superadmin.index', compact(
            'counts',
            'sucBreakdown',
            'users',
            'roleFilter',
            'sucFilter'
        ));
    }
}
