<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DbQuestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(storage_path('app/sandboxes'));
        $this->seed(DbQuestSeeder::class);
    }

    public function test_registration_renders_philippine_sucs_and_saves_custom_or_predefined_suc(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Benguet State University (BSU)')
            ->assertSee('Mariano Marcos State University (MMSU)')
            ->assertSee('Isabela State University (ISU)');

        $this->post('/register', [
            'name' => 'Maria Clara',
            'email' => 'maria@isu.edu.ph',
            'role' => 'student',
            'suc_name' => 'Isabela State University (ISU)',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/worlds');

        $user = User::where('email', 'maria@isu.edu.ph')->firstOrFail();
        $this->assertSame('Isabela State University (ISU)', $user->suc_name);
        $this->assertSame(1, $user->login_count);
        $this->assertNotNull($user->last_active_at);
    }

    public function test_super_admin_access_and_usage_monitoring(): void
    {
        $student = User::where('email', 'student@dbquest.test')->firstOrFail();
        $instructor = User::where('email', 'instructor@dbquest.test')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@dbquest.test')->firstOrFail();

        $this->actingAs($student)->get('/super-admin')->assertForbidden();
        $this->actingAs($instructor)->get('/super-admin')->assertForbidden();

        // /demo-login/super_admin must not sign in as super_admin
        $this->post('/demo-login/super_admin');
        $this->assertNotSame('super_admin', auth()->user()?->role);

        $this->actingAs($superAdmin)
            ->get('/super-admin')
            ->assertOk()
            ->assertSee('Exact Total Users')
            ->assertSee('Isabela State University (ISU)')
            ->assertSee('Prof. Elena Vance')
            ->assertSee('Alex Rivera');
    }
}
