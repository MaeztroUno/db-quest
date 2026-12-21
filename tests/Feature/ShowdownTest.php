<?php

namespace Tests\Feature;

use App\Livewire\ShowdownArena;
use App\Models\Mission;
use App\Models\Section;
use App\Models\SectionGroup;
use App\Models\SectionMembership;
use App\Models\ShowdownRoom;
use App\Models\ShowdownSubmission;
use App\Models\User;
use Database\Seeders\DbQuestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ShowdownTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(storage_path('app/sandboxes'));
        $this->seed(DbQuestSeeder::class);
    }

    public function test_multi_instructor_isolation_and_section_group_showdown_workflow(): void
    {
        $instructorA = User::where('email', 'instructor@dbquest.test')->firstOrFail();
        $instructorB = User::create([
            'name' => 'Prof. Second Instructor',
            'email' => 'instructor2@dbquest.test',
            'password' => Hash::make('password'),
            'role' => 'instructor',
        ]);

        $student1 = User::where('email', 'student@dbquest.test')->firstOrFail();
        $student2 = User::create([
            'name' => 'Teammate Two',
            'email' => 'student2@dbquest.test',
            'password' => Hash::make('password'),
            'role' => 'student',
        ]);

        // Instructor A creates Section + Groups
        $this->actingAs($instructorA)->post('/instructor/sections', [
            'name' => 'BSIT 2A',
            'code' => 'BSIT-2A',
        ])->assertRedirect('/instructor');

        $section = Section::where('code', 'BSIT-2A')->firstOrFail();
        $this->assertSame($instructorA->id, $section->instructor_id);

        // Instructor B cannot create groups in Instructor A's section
        $this->actingAs($instructorB)->post("/instructor/sections/{$section->id}/groups", [
            'name' => 'Rogue Group',
            'max_members' => 5,
        ])->assertForbidden();

        // Instructor A creates two groups
        $this->actingAs($instructorA)->post("/instructor/sections/{$section->id}/groups", [
            'name' => 'Alpha Squad',
            'max_members' => 4,
        ])->assertRedirect('/instructor');

        $this->actingAs($instructorA)->post("/instructor/sections/{$section->id}/groups", [
            'name' => 'Beta Squad',
            'max_members' => 4,
        ])->assertRedirect('/instructor');

        $alpha = SectionGroup::where('section_id', $section->id)->where('name', 'Alpha Squad')->firstOrFail();
        $beta = SectionGroup::where('section_id', $section->id)->where('name', 'Beta Squad')->firstOrFail();

        // Students request to join Section
        $this->actingAs($student1)->post('/sections/join', ['code' => 'BSIT-2A'])->assertRedirect();
        $this->actingAs($student2)->post('/sections/join', ['code' => 'BSIT-2A'])->assertRedirect();

        $m1 = SectionMembership::where('section_id', $section->id)->where('user_id', $student1->id)->firstOrFail();
        $m2 = SectionMembership::where('section_id', $section->id)->where('user_id', $student2->id)->firstOrFail();
        $this->assertSame('pending', $m1->status);

        // Student cannot join group before instructor approval
        $this->actingAs($student1)->post("/sections/{$section->id}/groups/join", [
            'section_group_id' => $alpha->id,
        ])->assertSessionHasErrors('group');

        // Instructor A approves both students
        $this->actingAs($instructorA)->post("/instructor/sections/{$section->id}/memberships/{$m1->id}", ['decision' => 'approved']);
        $this->actingAs($instructorA)->post("/instructor/sections/{$section->id}/memberships/{$m2->id}", ['decision' => 'approved']);

        // Both students join Alpha Squad (1-to-1 per section)
        $this->actingAs($student1)->post("/sections/{$section->id}/groups/join", ['section_group_id' => $alpha->id])->assertSessionHasNoErrors();
        $this->actingAs($student2)->post("/sections/{$section->id}/groups/join", ['section_group_id' => $alpha->id])->assertSessionHasNoErrors();

        // Student 1 cannot join Beta Squad in the same section (1-to-1 enforced)
        $this->actingAs($student1)->post("/sections/{$section->id}/groups/join", ['section_group_id' => $beta->id])->assertSessionHasErrors('group');

        // Instructor A launches Multi-Mission Showdown Room with time limits
        $mission1 = Mission::where('slug', 'the-missing-students')->firstOrFail();
        $mission2 = Mission::where('slug', 'top-five-honor-roll')->firstOrFail();

        $this->actingAs($instructorA)->post('/instructor/showdown', [
            'section_id' => $section->id,
            'mission_ids' => [$mission1->id, $mission2->id],
            'time_limits' => [
                $mission1->id => 60,
                $mission2->id => 90,
            ],
            'default_time_limit' => 60,
            'title' => 'Midterm SQL Showdown',
        ])->assertRedirect('/instructor');

        $room = ShowdownRoom::where('section_id', $section->id)->firstOrFail();
        $this->assertSame(2, $room->rounds()->count());

        // Student 1 submits passing SQL while timer is active -> Accepted, but 0 points recorded yet!
        Livewire::actingAs($student1)
            ->test(ShowdownArena::class, ['room' => $room])
            ->set('sql', "SELECT student_id, full_name, course FROM students WHERE course = 'BSIT';")
            ->call('executeSql')
            ->assertSet('lastPassed', true)
            ->assertSee('Answer locked');

        $submission = ShowdownSubmission::where('showdown_room_id', $room->id)
            ->where('section_group_id', $alpha->id)
            ->where('is_accepted', true)
            ->firstOrFail();

        $this->assertSame(0, $submission->score);
        $this->assertFalse($submission->points_awarded);

        // Student 2 (same group) tries to submit another answer -> Group is locked
        Livewire::actingAs($student2)
            ->test(ShowdownArena::class, ['room' => $room])
            ->set('sql', "SELECT student_id, full_name, course FROM students WHERE course = 'BSIT';")
            ->call('executeSql')
            ->assertSee('already submitted an accepted answer');

        // Student cannot advance rounds on the Live Board
        Livewire::actingAs($student1)
            ->test(ShowdownArena::class, ['room' => $room])
            ->call('nextRound')
            ->assertForbidden();

        // Instructor ends timer & scores Round 1 -> Points are now recorded!
        Livewire::actingAs($instructorA)
            ->test(ShowdownArena::class, ['room' => $room])
            ->call('scoreCurrentRound');

        $submission->refresh();
        $this->assertTrue($submission->points_awarded);
        $this->assertGreaterThan(0, $submission->score);

        // Instructor proceeds to Round 2
        Livewire::actingAs($instructorA)
            ->test(ShowdownArena::class, ['room' => $room])
            ->call('nextRound');

        $room->refresh();
        $this->assertSame($mission2->id, $room->mission_id);
        $this->assertSame(2, $room->currentRound->sort_order);
    }
}
