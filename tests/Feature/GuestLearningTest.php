<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GuestLearningTest extends TestCase
{
    use RefreshDatabase;

    private function module(User $teacher, int $number): LearningMaterial
    {
        $material = LearningMaterial::create([
            'created_by' => $teacher->id, 'title' => 'Materi '.$number, 'slot_number' => $number,
            'source_disk' => 'local', 'source_path' => 'materials/'.$number.'.pdf',
            'source_filename' => $number.'.pdf', 'source_mime' => 'application/pdf', 'source_size' => 100,
            'status' => 'published', 'conversion_status' => 'ready', 'slide_count' => 2,
        ]);
        foreach ([1, 2] as $page) {
            $path = 'materials/'.$number.'-'.$page.'.webp';
            Storage::disk('local')->put($path, 'test-image');
            $material->slides()->create(['slide_number' => $page, 'disk' => 'local', 'path' => $path,
                'mime_type' => 'image/webp', 'file_size' => 10, 'width' => 100, 'height' => 100]);
        }
        return $material;
    }

    private function quiz(User $teacher, LearningMaterial $material): array
    {
        $quiz = Quiz::create(['created_by' => $teacher->id, 'learning_material_id' => $material->id,
            'title' => 'Latihan', 'duration_minutes' => 10, 'status' => 'published', 'published_at' => now()]);
        $question = $quiz->questions()->create(['question' => 'Soal latihan?', 'points' => 25, 'position' => 1]);
        $correct = $question->options()->create(['label' => 'A', 'is_correct' => true, 'position' => 1]);
        $question->options()->create(['label' => 'B', 'is_correct' => false, 'position' => 2]);
        return [$quiz, $question, $correct];
    }

    public function test_guest_must_traverse_all_slides_and_only_can_practice_the_current_material(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $material = $this->module($teacher, 1);
        $other = $this->module($teacher, 2);
        [$quiz, $question, $correct] = $this->quiz($teacher, $material);
        [$otherQuiz] = $this->quiz($teacher, $other);
        $base = '/api/materials/'.$material->id.'/reading';
        $this->getJson('/api/materials')->assertOk()->assertJsonCount(2, 'materials');
        $this->get('/api/materials/'.$material->id.'/slides/'.$material->slides()->first()->id.'/image')->assertOk();
        $token = $this->postJson($base)->assertOk()->assertJsonCount(2, 'slides')->json('reading_token');
        $auth = ['reading_token' => $token];

        $this->postJson($base.'/practice', $auth)->assertForbidden();
        $this->postJson($base.'/advance', $auth + ['page' => 2])->assertUnprocessable();
        $this->postJson($base.'/advance', $auth + ['page' => 1])->assertOk()->assertJsonPath('completed', false);
        $this->postJson($base.'/advance', $auth + ['page' => 2])->assertOk()->assertJsonPath('practice_available', true);
        $this->postJson($base.'/practice', $auth)->assertOk()->assertJsonCount(1, 'quizzes')->assertJsonPath('quizzes.0.id', $quiz->id);
        $this->postJson($base.'/practice/'.$otherQuiz->id.'/start', $auth)->assertNotFound();
        $this->postJson('/api/materials/'.$other->id.'/reading/practice', $auth)->assertStatus(409);

        $start = $this->postJson($base.'/practice/'.$quiz->id.'/start', $auth)->assertOk()
            ->assertJsonMissingPath('quiz.questions.0.options.0.is_correct');
        $payload = $auth + ['attempt_token' => $start->json('attempt_token'),
            'answers' => [['question_id' => $question->id, 'option_id' => $correct->id]]];
        $this->postJson($base.'/practice/'.$quiz->id.'/submit', $payload)->assertOk()->assertJsonPath('result.score', 25);
        $this->assertDatabaseCount('quiz_attempts', 0);
        $newToken = $this->postJson($base)->assertOk()->json('reading_token');
        $this->postJson($base.'/practice', ['reading_token' => $newToken])->assertForbidden();
        $material->update(['source_path' => 'materials/revision.pdf']);
        $this->postJson($base.'/practice', $auth)->assertStatus(409);
    }

    public function test_authenticated_student_cannot_bypass_reading_gate_with_legacy_quiz_routes(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        [$quiz] = $this->quiz($teacher, $this->module($teacher, 1));
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->getJson('/api/quizzes/'.$quiz->id)->assertForbidden();
        $this->postJson('/api/quizzes/'.$quiz->id.'/attempts')->assertForbidden();
    }
}
