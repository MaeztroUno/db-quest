<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\SectionGroup;
use App\Models\SectionMembership;
use App\Models\ShowdownRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SectionPortalController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $memberships = SectionMembership::where('user_id', $user->id)
            ->with([
                'section.instructor',
                'section.groups' => fn ($q) => $q->withCount('memberships'),
                'section.showdownRooms' => fn ($q) => $q->where('status', '!=', 'ended')->with('mission'),
                'group',
            ])
            ->latest()
            ->get();

        $availableSections = Section::with('instructor')
            ->whereNotIn('id', $memberships->pluck('section_id'))
            ->orderBy('name')
            ->get();

        return view('sections.index', compact('user', 'memberships', 'availableSections'));
    }

    public function joinSection(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:16'],
        ]);

        $section = Section::where('code', strtoupper(trim($data['code'])))->first();
        if (! $section) {
            return back()->withErrors(['code' => 'Section code not found. Check with your instructor.']);
        }

        $existing = SectionMembership::where('section_id', $section->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existing) {
            return back()->with('status', "You already requested/joined {$section->name} (Status: {$existing->status}).");
        }

        SectionMembership::create([
            'section_id' => $section->id,
            'user_id' => Auth::id(),
            'status' => 'pending',
        ]);

        return back()->with('status', "Join request sent to {$section->name}. Waiting for instructor verification.");
    }

    public function joinGroup(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate([
            'section_group_id' => ['required', 'exists:section_groups,id'],
        ]);

        $membership = SectionMembership::where('section_id', $section->id)
            ->where('user_id', Auth::id())
            ->where('status', 'approved')
            ->first();

        if (! $membership) {
            return back()->withErrors(['group' => 'You must be verified & approved in this section first.']);
        }

        if ($membership->section_group_id !== null) {
            return back()->withErrors(['group' => '1-to-1 Group Rule: You already belong to a group in this section.']);
        }

        $group = SectionGroup::where('id', $data['section_group_id'])
            ->where('section_id', $section->id)
            ->withCount('memberships')
            ->firstOrFail();

        if ($group->memberships_count >= $group->max_members) {
            return back()->withErrors(['group' => "Group '{$group->name}' is already full."]);
        }

        $membership->update(['section_group_id' => $group->id]);

        return back()->with('status', "Joined group '{$group->name}' in {$section->name}!");
    }

    public function enterRoomByCode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_code' => ['required', 'string', 'max:16'],
        ]);

        $room = ShowdownRoom::where('room_code', strtoupper(trim($data['room_code'])))->first();
        if (! $room) {
            return back()->withErrors(['room_code' => 'Showdown room code not found.']);
        }

        return redirect()->route('showdown.show', $room->room_code);
    }
}
