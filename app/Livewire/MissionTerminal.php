<?php

namespace App\Livewire;

use App\Models\Mission;
use App\Models\MissionAttempt;
use App\Models\User;
use App\Services\AchievementService;
use App\Services\Sandbox\QueryGrader;
use App\Services\Sandbox\SandboxManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class MissionTerminal extends Component
{
    public Mission $mission;
    public string $sql = '';
    public bool $showHint = false;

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
    public int $rowCount = 0;
    public int $affectedRows = 0;
    public string $engine = 'SQLite';
    public int $xpEarnedThisRun = 0;

    /** @var list<string> */
    public array $newlyUnlockedAchievements = [];

    public function mount(Mission $mission, SandboxManager $sandbox): void
    {
        $this->mission = $mission->load('world');

        /** @var User $user */
        $user = Auth::user();
        if (! $this->mission->isUnlockedFor($user)) {
            $prev = $this->mission->previousMissionInWorld();
            session()->flash('status', "Mission locked! Complete '{$prev?->code}: {$prev?->title}' first to unlock {$this->mission->code}.");
            $this->redirectRoute('worlds.index');

            return;
        }

        $this->sql = (string) ($mission->starter_sql ?? '');
        $this->schemaOverview = $sandbox->getSchemaOverview($user, $this->mission);
    }

    public function executeSql(
        SandboxManager $sandbox,
        QueryGrader $grader,
        AchievementService $achievements,
    ): void {
        /** @var User $user */
        $user = Auth::user();

        $this->resetOutput();

        $result = $sandbox->executeForMission($user, $this->mission, $this->sql);
        $this->engine = $result->engine;
        $this->executionMs = $result->executionMs;
        $this->columns = $result->columns;
        $this->rows = $result->rows;
        $this->rowCount = $result->rowCount;
        $this->affectedRows = $result->affectedRows;
        $this->errorMessage = $result->errorMessage;

        // Refresh live schema in case student ran CREATE TABLE / INSERT / CREATE INDEX
        $this->schemaOverview = $sandbox->getSchemaOverview($user, $this->mission);

        $grade = $grader->evaluate($user, $this->mission, $result);
        $this->lastPassed = $grade['passed'];
        $this->feedbackMessage = $grade['feedback'];

        $alreadyPassed = $user->attempts()
            ->where('mission_id', $this->mission->id)
            ->where('is_passed', true)
            ->exists();

        $xpAwarded = 0;
        if ($grade['passed'] && ! $alreadyPassed) {
            $xpAwarded = $this->mission->xp_reward;
            $user->awardXp($xpAwarded);
            $this->xpEarnedThisRun = $xpAwarded;
        }

        MissionAttempt::create([
            'user_id' => $user->id,
            'mission_id' => $this->mission->id,
            'submitted_sql' => $this->sql,
            'is_passed' => $grade['passed'],
            'execution_ms' => $result->executionMs,
            'rows_returned' => $result->rowCount,
            'error_message' => $result->errorMessage,
            'xp_awarded' => $xpAwarded,
        ]);

        if ($grade['passed']) {
            $unlocked = $achievements->evaluateForUser($user, $this->mission);
            $this->newlyUnlockedAchievements = array_map(
                fn ($a) => "{$a->title} (+{$a->xp_bonus} XP)",
                $unlocked
            );
        }

        $xpNote = $this->xpEarnedThisRun > 0 ? " (+{$this->xpEarnedThisRun} XP)" : '';
        $this->dispatch('dq-alert', [
            'icon' => $grade['passed'] ? 'success' : 'error',
            'title' => $grade['passed'] ? "Mission Completed!{$xpNote}" : 'Query Check Failed',
            'text' => $grade['feedback'],
        ]);
    }

    public function resetSandbox(SandboxManager $sandbox): void
    {
        /** @var User $user */
        $user = Auth::user();
        $sandbox->resetSandbox($user, $this->mission);
        $this->schemaOverview = $sandbox->getSchemaOverview($user, $this->mission);
        $this->resetOutput();
        $this->feedbackMessage = 'Sandbox database reset to clean initial state.';

        $this->dispatch('dq-alert', [
            'icon' => 'info',
            'title' => 'Sandbox Reset',
            'text' => $this->feedbackMessage,
        ]);
    }

    public function toggleHint(): void
    {
        $this->showHint = ! $this->showHint;
    }

    public function previewTable(string $tableName, SandboxManager $sandbox): void
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $tableName)) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $this->resetOutput();

        $result = $sandbox->executeForMission($user, $this->mission, "SELECT * FROM {$tableName} LIMIT 5;");
        $this->engine = $result->engine;
        $this->executionMs = $result->executionMs;
        $this->columns = $result->columns;
        $this->rows = $result->rows;
        $this->rowCount = $result->rowCount;
        $this->errorMessage = $result->errorMessage;
        $this->feedbackMessage = "Previewing up to 5 rows from `{$tableName}` (not graded).";
    }

    private function resetOutput(): void
    {
        $this->columns = [];
        $this->rows = [];
        $this->lastPassed = null;
        $this->feedbackMessage = null;
        $this->errorMessage = null;
        $this->executionMs = 0;
        $this->rowCount = 0;
        $this->affectedRows = 0;
        $this->xpEarnedThisRun = 0;
        $this->newlyUnlockedAchievements = [];
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $recentAttempts = $user->attempts()
            ->where('mission_id', $this->mission->id)
            ->latest()
            ->limit(5)
            ->get();

        $isCompleted = $user->attempts()
            ->where('mission_id', $this->mission->id)
            ->where('is_passed', true)
            ->exists();

        $nextMission = Mission::where('is_published', true)
            ->where('sort_order', '>', $this->mission->sort_order)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        return view('livewire.mission-terminal', [
            'user' => $user->fresh(),
            'recentAttempts' => $recentAttempts,
            'isCompleted' => $isCompleted,
            'nextMission' => $nextMission,
        ])->layout('layouts.app', [
            'title' => "{$this->mission->code}: {$this->mission->title} — DB Quest",
            'isBossPage' => $this->mission->difficulty === 'boss',
        ]);
    }
}
