<?php

namespace App\Http\Controllers;

use App\Models\Mission;
use App\Models\MissionAttempt;
use App\Models\Section;
use App\Models\SectionGroup;
use App\Models\SectionMembership;
use App\Models\ShowdownRoom;
use App\Models\ShowdownRoomMission;
use App\Models\User;
use App\Models\World;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InstructorController extends Controller
{
    public function index(): View
    {
        abort_unless(Auth::user()?->isInstructor(), 403, 'Instructor access required.');

        $instructorId = Auth::id();

        $stats = [
            'students' => User::where('role', 'student')->count(),
            'missions' => Mission::count(),
            'attempts' => MissionAttempt::count(),
            'passed' => MissionAttempt::where('is_passed', true)->count(),
        ];

        $missions = Mission::with('world')
            ->withCount([
                'attempts',
                'attempts as passed_attempts_count' => fn ($q) => $q->where('is_passed', true),
            ])
            ->orderBy('world_id')
            ->orderBy('sort_order')
            ->get();

        $recentAttempts = MissionAttempt::with(['user', 'mission'])
            ->latest()
            ->limit(10)
            ->get();

        $worlds = World::orderBy('number')->get();

        // Multi-instructor: only load sections & showdown rooms owned by this instructor
        $sections = Section::where('instructor_id', $instructorId)
            ->with([
                'groups' => fn ($q) => $q->withCount('memberships'),
                'memberships' => fn ($q) => $q->with(['user', 'group'])->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END"),
                'showdownRooms' => fn ($q) => $q->with(['mission'])->withCount(['submissions as accepted_count' => fn ($s) => $s->where('is_accepted', true)]),
            ])
            ->latest()
            ->get();

        return view('instructor.index', compact('stats', 'missions', 'recentAttempts', 'worlds', 'sections'));
    }

    public function storeMission(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isInstructor(), 403, 'Instructor access required.');

        $data = $request->validate([
            'world_id' => ['required', 'exists:worlds,id'],
            'code' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:120'],
            'difficulty' => ['required', 'in:beginner,intermediate,advanced,boss'],
            'mode' => ['required', 'in:adventure,arena,dba'],
            'scenario' => ['required', 'string'],
            'objective' => ['required', 'string'],
            'hint' => ['nullable', 'string'],
            'starter_sql' => ['nullable', 'string'],
            'seed_sql' => ['required', 'string'],
            'evaluation_type' => ['required', 'in:result_set,ordered_result_set,state_assertion'],
            'expected_sql' => ['nullable', 'string'],
            'assertion_sql' => ['nullable', 'string'],
            'expected_assertion_value' => ['nullable', 'string', 'max:100'],
            'xp_reward' => ['required', 'integer', 'min:10', 'max:5000'],
        ]);

        $data['slug'] = Str::slug($data['code'] . '-' . $data['title']) . '-' . Str::lower(Str::random(4));
        $data['created_by'] = Auth::id();
        $data['sort_order'] = (Mission::max('sort_order') ?? 0) + 1;
        $data['boss_max_hp'] = $data['difficulty'] === 'boss' ? 1000 : null;

        Mission::create($data);

        return redirect()->route('instructor.index')->with('status', "Mission '{$data['title']}' created and published!");
    }

    public function destroyMission(Mission $mission): RedirectResponse
    {
        abort_unless(Auth::user()?->isInstructor(), 403, 'Instructor access required.');

        $title = $mission->title;
        $mission->delete();

        return redirect()->route('instructor.index')->with('status', "Mission '{$title}' deleted.");
    }

    public function storeSection(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isInstructor(), 403, 'Instructor access required.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:16', 'unique:sections,code'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $code = ! empty($data['code'])
            ? strtoupper(trim($data['code']))
            : 'SEC-' . strtoupper(Str::random(4));

        Section::create([
            'instructor_id' => Auth::id(),
            'name' => $data['name'],
            'code' => $code,
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('instructor.index')->with('status', "Section '{$data['name']}' created (Join Code: {$code}).");
    }

    public function decideMembership(Request $request, Section $section, SectionMembership $membership): RedirectResponse
    {
        abort_unless(Auth::user()?->isInstructor() && $section->instructor_id === Auth::id(), 403);
        abort_unless($membership->section_id === $section->id, 404);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $membership->update([
            'status' => $data['decision'],
            'approved_at' => $data['decision'] === 'approved' ? now() : null,
        ]);

        return redirect()->route('instructor.index')->with('status', "Student {$membership->user->name} marked as {$data['decision']}.");
    }

    public function storeGroup(Request $request, Section $section): RedirectResponse
    {
        abort_unless(Auth::user()?->isInstructor() && $section->instructor_id === Auth::id(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'max_members' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        SectionGroup::firstOrCreate(
            ['section_id' => $section->id, 'name' => trim($data['name'])],
            ['max_members' => $data['max_members']]
        );

        return redirect()->route('instructor.index')->with('status', "Group '{$data['name']}' added to {$section->name}.");
    }

    public function storeShowdownRoom(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isInstructor(), 403);

        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'mission_ids' => ['required_without:mission_id', 'array', 'min:1'],
            'mission_ids.*' => ['exists:missions,id'],
            'mission_id' => ['nullable', 'exists:missions,id'],
            'time_limits' => ['nullable', 'array'],
            'time_limits.*' => ['nullable', 'integer', 'min:15', 'max:3600'],
            'default_time_limit' => ['nullable', 'integer', 'min:15', 'max:3600'],
            'title' => ['required', 'string', 'max:120'],
        ]);

        $section = Section::where('id', $data['section_id'])
            ->where('instructor_id', Auth::id())
            ->firstOrFail();

        $missionIds = ! empty($data['mission_ids'])
            ? array_values(array_unique(array_map('intval', $data['mission_ids'])))
            : [(int) $data['mission_id']];

        $defaultTime = (int) ($data['default_time_limit'] ?? 60);
        $roomCode = 'ARENA-' . strtoupper(Str::random(4));

        $room = ShowdownRoom::create([
            'instructor_id' => Auth::id(),
            'section_id' => $section->id,
            'mission_id' => $missionIds[0],
            'room_code' => $roomCode,
            'title' => $data['title'],
            'status' => 'live',
            'default_time_limit' => $defaultTime,
            'started_at' => now(),
        ]);

        $firstRound = null;
        foreach ($missionIds as $idx => $missionId) {
            $limit = (int) ($data['time_limits'][$missionId] ?? $defaultTime);
            $limit = max(15, min(3600, $limit));
            $isFirst = $idx === 0;

            $round = ShowdownRoomMission::create([
                'showdown_room_id' => $room->id,
                'mission_id' => $missionId,
                'sort_order' => $idx + 1,
                'time_limit_seconds' => $limit,
                'status' => $isFirst ? 'active' : 'pending',
                'started_at' => $isFirst ? now() : null,
                'ends_at' => $isFirst ? now()->addSeconds($limit) : null,
            ]);

            if ($isFirst) {
                $firstRound = $round;
            }
        }

        if ($firstRound) {
            $room->update(['current_round_id' => $firstRound->id]);
        }

        $count = count($missionIds);

        return redirect()->route('instructor.index')->with('status', "Live Showdown '{$room->title}' launched with {$count} mission(s)! Room Code: {$room->room_code}");
    }

    public function toggleShowdownRoom(ShowdownRoom $room): RedirectResponse
    {
        abort_unless(Auth::user()?->isInstructor() && $room->instructor_id === Auth::id(), 403);

        $nextStatus = $room->status === 'live' ? 'ended' : 'live';
        $room->update([
            'status' => $nextStatus,
            'ended_at' => $nextStatus === 'ended' ? now() : null,
        ]);

        return redirect()->route('instructor.index')->with('status', "Showdown {$room->room_code} is now {$nextStatus}.");
    }
}
