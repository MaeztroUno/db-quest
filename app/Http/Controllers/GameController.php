<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\World;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GameController extends Controller
{
    public function landing(): View
    {
        $worlds = World::where('is_published', true)
            ->orderBy('number')
            ->with(['missions' => function ($query) {
                $query->where('is_published', true)
                    ->orderBy('sort_order')
                    ->orderBy('id');
            }])
            ->get();

        $totalMissions = $worlds->sum(fn ($w) => $w->missions->count());
        $totalXpAvailable = $worlds->sum(fn ($w) => $w->missions->sum('xp_reward'));

        return view('landing', compact('worlds', 'totalMissions', 'totalXpAvailable'));
    }

    public function worlds(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();
        $mode = $request->query('mode', 'all');

        $worlds = World::where('is_published', true)
            ->orderBy('number')
            ->with(['missions' => function ($query) use ($mode) {
                $query->where('is_published', true)
                    ->orderBy('sort_order')
                    ->orderBy('id');
                if ($mode !== 'all') {
                    $query->where('mode', $mode);
                }
            }])
            ->get();

        $completedIds = $user->completedMissionIds();
        $nextMission = \App\Models\Mission::where('is_published', true)
            ->whereNotIn('id', $completedIds ?: [0])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with('world')
            ->first();

        $totalMissions = \App\Models\Mission::where('is_published', true)->count();

        $topPlayers = User::where('role', 'student')
            ->orderByDesc('xp')
            ->orderByDesc('level')
            ->limit(5)
            ->get();

        $achievements = $user->achievements()->get();

        return view('game.worlds', compact(
            'user',
            'worlds',
            'completedIds',
            'nextMission',
            'totalMissions',
            'topPlayers',
            'achievements',
            'mode'
        ));
    }

    public function leaderboard(): View
    {
        $players = User::where('role', 'student')
            ->withCount(['attempts as passed_count' => fn ($q) => $q->where('is_passed', true)])
            ->orderByDesc('xp')
            ->orderByDesc('level')
            ->limit(50)
            ->get();

        return view('game.leaderboard', compact('players'));
    }
}
