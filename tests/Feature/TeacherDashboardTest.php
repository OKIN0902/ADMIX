<?php

namespace Tests\Feature;

use App\Models\SimulationSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_dashboard_summarizes_latest_student_stage_results(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $completed = User::factory()->create(['role' => 'murid', 'name' => 'Aisyah Putri']);
        User::factory()->create(['role' => 'murid', 'name' => 'Bagas Pratama']);

        $session = SimulationSession::create([
            'user_id' => $completed->id,
            'current_step' => 8,
            'mistakes' => 0,
            'order_found' => true,
            'status' => 'passed',
            'stars' => 3,
            'case_code' => 'ADMIX-01',
            'case_snapshot' => ['case_code' => 'ADMIX-01'],
        ]);
        $session->messages()->create([
            'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'kind' => 'logbook',
            'input' => '{}',
            'result' => ['stars' => 3, 'can_open_stage_3' => true],
        ]);
        $session->messages()->create([
            'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'kind' => 'letter',
            'input' => '{}',
            'result' => ['stars' => 3, 'completed' => true],
        ]);

        Sanctum::actingAs($teacher);
        $this->getJson('/api/teacher/dashboard')
            ->assertOk()
            ->assertJsonPath('summary.total_students', 2)
            ->assertJsonPath('summary.completed_all_stages', 1)
            ->assertJsonPath('summary.not_started', 1)
            ->assertJsonPath('average_stars.stage_1', 3.0)
            ->assertJsonPath('average_stars.stage_2', 3.0)
            ->assertJsonPath('average_stars.stage_3', 3.0);

        $this->getJson('/api/teacher/students?progress=completed')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('students.0.name', 'Aisyah Putri');
    }

    public function test_student_cannot_access_teacher_dashboard(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->getJson('/api/teacher/dashboard')->assertForbidden();
    }
}
