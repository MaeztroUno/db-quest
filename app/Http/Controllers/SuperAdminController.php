<?php

namespace App\Http\Controllers;

use App\Models\DeveloperProject;
use App\Models\MissionAttempt;
use App\Models\Section;
use App\Models\ShowdownSubmission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        $projects = DeveloperProject::latest()->get();

        return view('superadmin.index', compact(
            'counts',
            'sucBreakdown',
            'users',
            'projects',
            'roleFilter',
            'sucFilter'
        ));
    }

    public function storeProject(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403, 'Super Admin access required.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'tech_stack' => ['nullable', 'string', 'max:255'],
            'zip_file' => ['nullable', 'file', 'mimes:zip', 'max:51200'],
            'external_zip_url' => ['nullable', 'url', 'max:500'],
        ]);

        if (! $request->hasFile('zip_file') && empty($data['external_zip_url'])) {
            return back()->withErrors(['zip_file' => 'Please upload a .zip file or provide an external .zip URL.'])->withInput();
        }

        $slug = Str::slug($data['title']) . '-' . Str::lower(Str::random(4));
        $fileName = null;
        $filePath = null;
        $fileSize = 0;

        if ($request->hasFile('zip_file')) {
            $file = $request->file('zip_file');
            $fileName = $file->getClientOriginalName();
            $fileSize = (int) $file->getSize();
            $storedName = $slug . '.zip';
            $filePath = Storage::disk('public')->putFileAs('projects', $file, $storedName);
        }

        DeveloperProject::create([
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'],
            'tech_stack' => $data['tech_stack'] ?? null,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'external_zip_url' => $data['external_zip_url'] ?? null,
            'file_size' => $fileSize,
            'is_published' => true,
        ]);

        return redirect()->route('superadmin.index')->with('status', "Project '{$data['title']}' published to Developer Portfolio!");
    }

    public function destroyProject(DeveloperProject $project): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403, 'Super Admin access required.');

        if ($project->file_path && Storage::disk('public')->exists($project->file_path)) {
            Storage::disk('public')->delete($project->file_path);
        }

        $title = $project->title;
        $project->delete();

        return redirect()->route('superadmin.index')->with('status', "Project '{$title}' removed from Portfolio.");
    }
}
