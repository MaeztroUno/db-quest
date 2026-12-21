<?php

namespace Tests\Feature;

use App\Livewire\MissionTerminal;
use App\Models\Mission;
use App\Models\User;
use App\Services\Sandbox\SandboxManager;
use Database\Seeders\DbQuestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class DbQuestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(storage_path('app/sandboxes'));
        $this->seed(DbQuestSeeder::class);
    }

    public function test_guest_sees_public_landing_page_and_worlds_requires_auth(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Master Real Databases')
            ->assertSee('Database Fundamentals')
            ->assertSee('The Missing Students');

        $this->get('/worlds')->assertRedirect('/login');

        $student = User::where('email', 'student@dbquest.test')->firstOrFail();

        $this->actingAs($student)
            ->get('/worlds')
            ->assertOk()
            ->assertSee('Database Fundamentals')
            ->assertSee('The Missing Students')
            ->assertSee('The Phantom Duplicate Anomaly');
    }

    public function test_student_executes_real_sql_in_isolated_sandbox_and_earns_xp(): void
    {
        $student = User::where('email', 'student@dbquest.test')->firstOrFail();
        $mission = Mission::where('slug', 'the-missing-students')->firstOrFail();

        Livewire::actingAs($student)
            ->test(MissionTerminal::class, ['mission' => $mission])
            ->set('sql', "SELECT student_id, full_name, course FROM students WHERE course = 'BSIT';")
            ->call('executeSql')
            ->assertSet('errorMessage', null)
            ->assertSet('lastPassed', true)
            ->assertSet('rowCount', 4)
            ->assertSet('xpEarnedThisRun', 100);

        $student->refresh();
        // 100 XP from mission + 50 XP from 'First Blood Query' achievement
        $this->assertSame(150, $student->xp);
        $this->assertDatabaseHas('mission_attempts', [
            'user_id' => $student->id,
            'mission_id' => $mission->id,
            'is_passed' => true,
        ]);
    }

    public function test_ddl_state_assertion_and_sandbox_reset(): void
    {
        $student = User::where('email', 'student@dbquest.test')->firstOrFail();
        $mission = Mission::where('slug', 'build-registrar-table')->firstOrFail();

        Livewire::actingAs($student)
            ->test(MissionTerminal::class, ['mission' => $mission])
            ->set('sql', 'CREATE TABLE courses (course_code TEXT PRIMARY KEY, course_title TEXT NOT NULL);')
            ->call('executeSql')
            ->assertSet('errorMessage', null)
            ->assertSet('lastPassed', true)
            ->call('resetSandbox');

        $sandbox = app(SandboxManager::class);
        $tables = collect($sandbox->getSchemaOverview($student, $mission))->pluck('name')->all();
        $this->assertNotContains('courses', $tables);
        $this->assertContains('students', $tables);
    }

    public function test_safety_guard_blocks_restricted_commands(): void
    {
        $student = User::where('email', 'student@dbquest.test')->firstOrFail();
        $mission = Mission::where('slug', 'the-missing-students')->firstOrFail();

        Livewire::actingAs($student)
            ->test(MissionTerminal::class, ['mission' => $mission])
            ->set('sql', 'PRAGMA table_info(students);')
            ->call('executeSql')
            ->assertSet('lastPassed', false)
            ->assertSee('Restricted command detected');
    }

    public function test_sequential_mission_unlock_requires_mission_one_first(): void
    {
        $student = User::where('email', 'student@dbquest.test')->firstOrFail();
        $mission1 = Mission::where('slug', 'build-registrar-table')->firstOrFail();
        $mission2 = Mission::where('slug', 'enlist-the-freshmen')->firstOrFail();

        $this->assertTrue($mission1->isUnlockedFor($student));
        $this->assertFalse($mission2->isUnlockedFor($student));

        // Direct visit to Mission 2 redirects back to /worlds until Mission 1 is passed
        $this->actingAs($student)->get("/missions/{$mission2->slug}")->assertRedirect('/worlds');

        // Pass Mission 1 -> Mission 2 unlocks
        Livewire::actingAs($student)
            ->test(MissionTerminal::class, ['mission' => $mission1])
            ->set('sql', 'CREATE TABLE courses (course_code TEXT PRIMARY KEY, course_title TEXT NOT NULL);')
            ->call('executeSql')
            ->assertSet('lastPassed', true);

        $this->assertTrue($mission2->isUnlockedFor($student));
        $this->actingAs($student)->get("/missions/{$mission2->slug}")->assertOk();
    }

    public function test_instructor_hq_access_control(): void
    {
        $student = User::where('email', 'student@dbquest.test')->firstOrFail();
        $instructor = User::where('email', 'instructor@dbquest.test')->firstOrFail();

        $this->actingAs($student)->get('/instructor')->assertForbidden();
        $this->actingAs($instructor)->get('/instructor')->assertOk()->assertSee('Instructor Command Center');
    }
}
