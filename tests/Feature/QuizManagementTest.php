<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\LearningMaterial;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuizManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_questions_and_publish_quiz(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        Sanctum::actingAs($teacher);
        $material = LearningMaterial::create([
            'created_by' => $teacher->id, 'title' => 'Materi Telepon', 'slot_number' => 2,
            'source_path' => 'materials/telepon.pdf', 'source_filename' => 'telepon.pdf',
            'source_mime' => 'application/pdf', 'source_size' => 100,
            'status' => 'published', 'conversion_status' => 'ready',
        ]);
        $this->postJson('/api/teacher/quizzes', [
            'title' => 'Tanpa materi', 'duration_minutes' => 10,
        ])->assertUnprocessable();

        $quizId = $this->postJson('/api/teacher/quizzes', [
            'title' => 'Etika Bertelepon',
            'description' => 'Kuis materi pelayanan prima.',
            'learning_material_id' => $material->id,
            'duration_minutes' => 10,
        ])->assertCreated()->json('quiz.id');

        $this->putJson('/api/teacher/quizzes/'.$quizId.'/questions', [
            'questions' => [[
                'question' => 'Apa yang dilakukan petugas saat membuka telepon?',
                'points' => 20,
                'explanation' => 'Petugas mengucapkan salam dan menyebutkan nama perusahaan.',
                'options' => [
                    ['label' => 'Langsung meminta nomor pesanan', 'is_correct' => false],
                    ['label' => 'Mengucapkan salam dan menyebutkan nama perusahaan', 'is_correct' => true],
                    ['label' => 'Meminta pelanggan membaca katalog', 'is_correct' => false],
                ],
            ]],
        ])->assertOk()->assertJsonPath('question_count', 1);

        $this->postJson('/api/teacher/quizzes/'.$quizId.'/publish')
            ->assertOk()
            ->assertJsonPath('quiz.status', 'published');
    }

    public function test_each_question_must_have_exactly_one_correct_option(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'teacher']));
        $quiz = Quiz::create([
            'created_by' => auth()->id(),
            'title' => 'Quiz Validasi',
            'stage' => 1,
            'duration_minutes' => 10,
            'status' => 'draft',
        ]);

        $this->putJson('/api/teacher/quizzes/'.$quiz->id.'/questions', [
            'questions' => [[
                'question' => 'Pertanyaan uji?',
                'points' => 10,
                'options' => [
                    ['label' => 'Pilihan A', 'is_correct' => true],
                    ['label' => 'Pilihan B', 'is_correct' => true],
                ],
            ]],
        ])->assertUnprocessable();
    }

    public function test_student_cannot_see_correct_answer_before_submission_and_score_is_server_calculated(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $quiz = Quiz::create([
            'created_by' => $teacher->id,
            'title' => 'Konsep Dasar Pelayanan Prima',
            'stage' => 1,
            'duration_minutes' => 10,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $question = $quiz->questions()->create([
            'question' => 'Apa arti pelayanan prima?',
            'points' => 25,
            'position' => 1,
        ]);
        $correct = $question->options()->create([
            'label' => 'Pelayanan terbaik untuk memenuhi kebutuhan pelanggan',
            'is_correct' => true,
            'position' => 1,
        ]);
        $question->options()->create([
            'label' => 'Menyelesaikan percakapan secepat mungkin',
            'is_correct' => false,
            'position' => 2,
        ]);

        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->getJson('/api/quizzes/'.$quiz->id)
            ->assertOk()
            ->assertJsonMissingPath('quiz.questions.0.options.0.is_correct');

        $attemptId = $this->postJson('/api/quizzes/'.$quiz->id.'/attempts')
            ->assertCreated()->json('attempt.id');

        $this->postJson('/api/quiz-attempts/'.$attemptId.'/submit', [
            'answers' => [
                ['question_id' => $question->id, 'option_id' => $correct->id],
            ],
        ])->assertOk()
            ->assertJsonPath('result.score', 25)
            ->assertJsonPath('result.max_score', 25)
            ->assertJsonPath('result.correct_answers', 1)
            ->assertJsonPath('result.total_questions', 1);

        $this->postJson('/api/quiz-attempts/'.$attemptId.'/submit', [
            'answers' => [
                ['question_id' => $question->id, 'option_id' => $correct->id],
            ],
        ])->assertStatus(409);
    }

    public function test_teacher_can_view_quiz_attempt_summary_and_answer_detail(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'murid', 'name' => 'Testing Student']);
        $quiz = Quiz::create([
            'created_by' => $teacher->id,
            'title' => 'Kuis Pelayanan Prima',
            'stage' => 1,
            'duration_minutes' => 10,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $question = $quiz->questions()->create([
            'question' => 'Apa tindakan pertama petugas?',
            'points' => 20,
            'position' => 1,
        ]);
        $correct = $question->options()->create([
            'label' => 'Mendengarkan pelanggan',
            'is_correct' => true,
            'position' => 1,
        ]);
        $question->options()->create([
            'label' => 'Mengakhiri percakapan',
            'is_correct' => false,
            'position' => 2,
        ]);
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->id,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(2),
            'submitted_at' => now(),
            'score' => 20,
            'max_score' => 20,
            'correct_answers' => 1,
            'total_questions' => 1,
        ]);
        $attempt->answers()->create([
            'quiz_question_id' => $question->id,
            'quiz_option_id' => $correct->id,
            'is_correct' => true,
            'points_awarded' => 20,
        ]);

        Sanctum::actingAs($teacher);
        $this->getJson('/api/teacher/quizzes/'.$quiz->id.'/attempts')
            ->assertOk()
            ->assertJsonPath('summary.total_attempts', 1)
            ->assertJsonPath('summary.submitted_attempts', 1)
            ->assertJsonPath('summary.average_percentage', 100)
            ->assertJsonPath('attempts.data.0.student.name', 'Testing Student')
            ->assertJsonPath('attempts.data.0.score', 20);

        $this->getJson('/api/teacher/quizzes/'.$quiz->id.'/attempts/'.$attempt->id)
            ->assertOk()
            ->assertJsonPath('attempt.student.name', 'Testing Student')
            ->assertJsonPath('attempt.answers.0.selected_option', 'Mendengarkan pelanggan')
            ->assertJsonPath('attempt.answers.0.correct_option', 'Mendengarkan pelanggan')
            ->assertJsonPath('attempt.answers.0.is_correct', true)
            ->assertJsonPath('attempt.answers.0.points_awarded', 20);
    }

    public function test_student_cannot_access_teacher_quiz_management(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'murid']));
        $this->getJson('/api/teacher/quizzes')->assertForbidden();
    }
}

