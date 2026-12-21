<?php

namespace App\Livewire;

use App\Models\SectionMembership;
use App\Models\ShowdownRoom;
use App\Models\ShowdownRoomMission;
use App\Models\ShowdownSubmission;
use App\Models\User;
use App\Services\Sandbox\QueryGrader;
use App\Services\Sandbox\SandboxManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class ShowdownArena extends Component
{
    public ShowdownRoom $room;
    public string $sql = '';
    public ?int $loadedRoundId = null;

    /** @var list<string> */
    public array $columns = [];

    /** @var list<array<string, mixed>> */
    public array $rows = [];

    /** @var list<array{name: string, columns: list<array{name: string, type: string, pk: bool}>, row_count: int}> */
    public array $schemaOverview = [];

    public ?bool $lastPassed = null;
    public ?string $feedbackMessage = null;
    public ?string $errorMessage = null;
    public int $executionMs = 0;

    public function mount(ShowdownRoom $room, SandboxManager $sandbox): void
    {
        $this->room = $room->load(['section.groups', 'mission', 'rounds.mission', 'currentRound.mission', 'instructor']);

        /** @var User $user */
        $user = Auth::user();
        $this->authorizeRoomAccess($user);

        $activeMission = $this->getActiveMission();
        $this->loadedRoundId = $this->room->current_round_id;
        $this->sql = (string) ($activeMission->starter_sql ?? '');
        $this->schemaOverview = $sandbox->getSchemaOverview($user, $activeMission);
    }

    public function executeSql(SandboxManager $sandbox, QueryGrader $grader): void
    {
        /** @var User $user */
        $user = Auth::user();
        $this->room->refresh()->load(['currentRound.mission', 'mission']);
        $round = $this->room->currentRound;

        if (! $round || $this->room->status !== 'live') {
            $this->lastPassed = false;
            $this->feedbackMessage = 'This Showdown room is not currently live.';

            return;
        }

        if ($round->status === 'scored' || $round->isTimerExpired()) {
            $this->finalizeRoundScoring($round);
            $this->lastPassed = false;
            $this->feedbackMessage = 'Time limit has ended for this round! Waiting for the instructor to proceed to the next mission.';
            $this->dispatch('dq-alert', [
                'icon' => 'warning',
                'title' => 'Time Limit Reached',
                'text' => $this->feedbackMessage,
            ]);

            return;
        }

        $membership = $this->getApprovedMembership($user);
        if (! $membership || ! $membership->group) {
            $this->lastPassed = false;
            $this->feedbackMessage = 'Only approved section members assigned to a group can submit answers.';

            return;
        }

        $alreadyAccepted = ShowdownSubmission::where('showdown_room_mission_id', $round->id)
            ->where('section_group_id', $membership->section_group_id)
            ->where('is_accepted', true)
            ->exists();

        if ($alreadyAccepted) {
            $this->lastPassed = true;
            $this->feedbackMessage = "Locked: Group '{$membership->group->name}' already submitted an accepted answer. Points will be tallied after the timer ends.";

            return;
        }

        $this->columns = [];
        $this->rows = [];
        $this->errorMessage = null;

        $mission = $round->mission;
        $result = $sandbox->executeForMission($user, $mission, $this->sql);
        $this->columns = $result->columns;
        $this->rows = $result->rows;
        $this->executionMs = $result->executionMs;
        $this->errorMessage = $result->errorMessage;

        $grade = $grader->evaluate($user, $mission, $result);
        $this->lastPassed = $grade['passed'];

        $acceptedNow = false;
        if ($grade['passed']) {
            $acceptedNow = DB::transaction(function () use ($round, $membership, $user, $result, $grade) {
                $exists = ShowdownSubmission::where('showdown_room_mission_id', $round->id)
                    ->where('section_group_id', $membership->section_group_id)
                    ->where('is_accepted', true)
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    return false;
                }

                // Do NOT record points yet! Points are calculated after the round time limit ends.
                ShowdownSubmission::create([
                    'showdown_room_id' => $this->room->id,
                    'showdown_room_mission_id' => $round->id,
                    'section_group_id' => $membership->section_group_id,
                    'submitted_by' => $user->id,
                    'submitted_sql' => $this->sql,
                    'is_passed' => true,
                    'is_accepted' => true,
                    'execution_ms' => $result->executionMs,
                    'score' => 0,
                    'points_awarded' => false,
                    'feedback' => $grade['feedback'],
                ]);

                return true;
            });
        } else {
            ShowdownSubmission::create([
                'showdown_room_id' => $this->room->id,
                'showdown_room_mission_id' => $round->id,
                'section_group_id' => $membership->section_group_id,
                'submitted_by' => $user->id,
                'submitted_sql' => $this->sql,
                'is_passed' => false,
                'is_accepted' => false,
                'execution_ms' => $result->executionMs,
                'score' => 0,
                'points_awarded' => false,
                'feedback' => $grade['feedback'],
            ]);
        }

        if ($grade['passed']) {
            $this->feedbackMessage = $acceptedNow
                ? "Answer locked for Group '{$membership->group->name}'! Points will be scored once the round timer ends."
                : "Another teammate already locked in an answer for Group '{$membership->group->name}'.";
        } else {
            $this->feedbackMessage = $grade['feedback'];
        }

        $this->dispatch('dq-alert', [
            'icon' => $grade['passed'] ? 'success' : 'error',
            'title' => $grade['passed'] ? 'Answer Locked (Pending Timer)' : 'Query Check Failed',
            'text' => $this->feedbackMessage,
        ]);
    }

    /**
     * Instructor-only: End the current round timer early and tally points immediately.
     */
    public function scoreCurrentRound(): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isInstructor() && $this->room->instructor_id === $user->id, 403);

        $round = $this->room->currentRound()->first();
        if (! $round) {
            return;
        }

        if ($round->status === 'active') {
            $round->update(['ends_at' => now()]);
            $this->finalizeRoundScoring($round);
        }

        $this->dispatch('dq-alert', [
            'icon' => 'success',
            'title' => "Round {$round->sort_order} Scored!",
            'text' => 'Points have been tallied and awarded to groups on the Live Board.',
        ]);
    }

    /**
     * Instructor-only: Advance the Live Board to the next mission in the queue.
     */
    public function nextRound(SandboxManager $sandbox): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isInstructor() && $this->room->instructor_id === $user->id, 403);

        $current = $this->room->currentRound()->first();
        if ($current && $current->status !== 'scored') {
            $current->update(['ends_at' => now()]);
            $this->finalizeRoundScoring($current);
        }

        $next = $this->room->rounds()
            ->where('sort_order', '>', $current?->sort_order ?? 0)
            ->orderBy('sort_order')
            ->first();

        if (! $next) {
            $this->room->update([
                'status' => 'ended',
                'ended_at' => now(),
            ]);

            $this->dispatch('dq-alert', [
                'icon' => 'info',
                'title' => 'Showdown Complete!',
                'text' => 'All mission rounds have been completed and scored.',
            ]);

            return;
        }

        $next->update([
            'status' => 'active',
            'started_at' => now(),
            'ends_at' => now()->addSeconds($next->time_limit_seconds),
        ]);

        $this->room->update([
            'current_round_id' => $next->id,
            'mission_id' => $next->mission_id,
        ]);

        $this->syncRoundState($sandbox);

        $this->dispatch('dq-alert', [
            'icon' => 'success',
            'title' => "Round {$next->sort_order} Started!",
            'text' => "{$next->mission->code}: {$next->mission->title} ({$next->time_limit_seconds}s timer)",
        ]);
    }

    private function finalizeRoundScoring(ShowdownRoomMission $round): void
    {
        DB::transaction(function () use ($round) {
            $lockedRound = ShowdownRoomMission::where('id', $round->id)->lockForUpdate()->first();
            if (! $lockedRound || $lockedRound->status === 'scored') {
                return;
            }

            $mission = $lockedRound->mission;
            $accepted = ShowdownSubmission::where('showdown_room_mission_id', $lockedRound->id)
                ->where('is_accepted', true)
                ->where('is_passed', true)
                ->where('points_awarded', false)
                ->orderBy('created_at')
                ->get();

            foreach ($accepted as $rank => $submission) {
                $speedBonus = max(0, 50 - ($rank * 10));
                $points = $mission->xp_reward + $speedBonus;

                $submission->update([
                    'score' => $points,
                    'points_awarded' => true,
                ]);

                SectionMembership::where('section_group_id', $submission->section_group_id)
                    ->where('status', 'approved')
                    ->with('user')
                    ->get()
                    ->each(fn ($m) => $m->user?->awardXp($points));
            }

            $lockedRound->update([
                'status' => 'scored',
                'scored_at' => now(),
            ]);
        });
    }

    private function syncRoundState(SandboxManager $sandbox): void
    {
        $this->room->refresh()->load(['currentRound.mission', 'mission', 'rounds.mission']);
        if ($this->room->current_round_id !== $this->loadedRoundId) {
            $this->loadedRoundId = $this->room->current_round_id;
            $mission = $this->getActiveMission();
            $this->sql = (string) ($mission->starter_sql ?? '');
            $this->columns = [];
            $this->rows = [];
            $this->lastPassed = null;
            $this->feedbackMessage = null;
            $this->errorMessage = null;
            $this->schemaOverview = $sandbox->getSchemaOverview(Auth::user(), $mission);
        }
    }

    private function getActiveMission()
    {
        return $this->room->currentRound?->mission ?? $this->room->mission;
    }

    private function authorizeRoomAccess(User $user): void
    {
        if ($user->isInstructor() && $this->room->instructor_id === $user->id) {
            return;
        }

        $membership = $this->getApprovedMembership($user);
        abort_unless($membership && $membership->section_group_id !== null, 403, 'You must be an approved member of a group in this section to enter.');
    }

    private function getApprovedMembership(User $user): ?SectionMembership
    {
        return SectionMembership::where('section_id', $this->room->section_id)
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->with('group')
            ->first();
    }

    public function render(SandboxManager $sandbox): View
    {
        $this->syncRoundState($sandbox);

        /** @var User $user */
        $user = Auth::user();
        $isOwnerInstructor = $user->isInstructor() && $this->room->instructor_id === $user->id;
        $membership = $this->getApprovedMembership($user);
        $currentRound = $this->room->currentRound;

        // Auto-score once the round timer expires
        if ($currentRound && $currentRound->status === 'active' && $currentRound->isTimerExpired()) {
            $this->finalizeRoundScoring($currentRound);
            $currentRound->refresh();
        }

        // Cumulative group scores across all scored rounds in this room
        $cumulativeScores = ShowdownSubmission::where('showdown_room_id', $this->room->id)
            ->where('points_awarded', true)
            ->selectRaw('section_group_id, SUM(score) as total_score, COUNT(*) as rounds_won')
            ->groupBy('section_group_id')
            ->get()
            ->keyBy('section_group_id');

        // Current round accepted submissions (without revealing points until scored!)
        $roundSubmissions = $currentRound
            ? ShowdownSubmission::where('showdown_room_mission_id', $currentRound->id)
                ->where('is_accepted', true)
                ->with('author')
                ->get()
                ->keyBy('section_group_id')
            : collect();

        $leaderboard = $this->room->section->groups->map(function ($group) use ($cumulativeScores, $roundSubmissions) {
            $cum = $cumulativeScores->get($group->id);
            $curSub = $roundSubmissions->get($group->id);

            return [
                'group_id' => $group->id,
                'group_name' => $group->name,
                'total_score' => (int) ($cum?->total_score ?? 0),
                'rounds_won' => (int) ($cum?->rounds_won ?? 0),
                'round_submitted' => $curSub !== null,
                'round_scored' => (bool) ($curSub?->points_awarded ?? false),
                'round_points' => (int) ($curSub?->score ?? 0),
                'author' => $curSub?->author?->name ?? null,
            ];
        })->sortBy([
            ['total_score', 'desc'],
            ['round_submitted', 'desc'],
        ])->values();

        $groupLockedThisRound = ($membership?->section_group_id && $currentRound)
            ? $roundSubmissions->has($membership->section_group_id)
            : false;

        $hasNextRound = $currentRound
            ? $this->room->rounds()->where('sort_order', '>', $currentRound->sort_order)->exists()
            : false;

        return view('livewire.showdown-arena', [
            'user' => $user,
            'isOwnerInstructor' => $isOwnerInstructor,
            'membership' => $membership,
            'currentRound' => $currentRound,
            'activeMission' => $this->getActiveMission(),
            'remainingSeconds' => $currentRound?->remainingSeconds() ?? 0,
            'totalRounds' => $this->room->rounds->count(),
            'hasNextRound' => $hasNextRound,
            'leaderboard' => $leaderboard,
            'groupLockedThisRound' => $groupLockedThisRound,
        ])->layout('layouts.app', [
            'title' => "Showdown {$this->room->room_code} — DB Quest",
            'isBossPage' => true,
        ]);
    }
}
