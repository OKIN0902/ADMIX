<?php

namespace Tests\\Feature;

use App\\Models\\LearningMaterial;
use App\\Models\\Quiz;
use App\\Models\\User;
use Database\\Seeders\\FixedMaterialQuizSeeder;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Tests\\TestCase;

class FixedMaterialQuizSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_three_published_material_quizzes_with_twenty_questions_each(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        foreach ([
            1 => 'Konsep Dasar Pelayanan Prima',
            2 => 'Pelayanan Prima Melalui Telepon',
            3 => 'Pelayanan Prima Secara Tertulis',
        ] as $slot => $title) {
            LearningMaterial::create([
                'created_by' => $teacher->id,
                'title' => $title,
                'slot_number' => $slot,
                'sort_order' => $slot,
                'source_path' => "materials/materi-{$slot}.pdf",
                'source_filename' => "Materi {$slot}.pdf",
                'source_mime' => 'application/pdf',
                'source_size' => 100,
                'status' => 'published',
                'conversion_status' => 'ready',
                'slide_count' => 1,
            ]);
        }

        $this->seed(FixedMaterialQuizSeeder::class);

        $quizzes = Quiz::whereNotNull('learning_material_id')->with('questions.options')->get();
        $this->assertCount(3, $quizzes);

        foreach ($quizzes as $quiz) {
            $this->assertSame('published', $quiz->status);
            $this->assertSame(20, $quiz->duration_minutes);
            $this->assertCount(20, $quiz->questions);
            $this->assertSame(100, (int) $quiz->questions->sum('points'));

            foreach ($quiz->questions as $question) {
                $this->assertCount(4, $question->options);
                $this->assertSame(1, $question->options->where('is_correct', true)->count());
            }
        }

        // Re-running the seeder updates the same three quizzes instead of duplicating them.
        $this->seed(FixedMaterialQuizSeeder::class);
        $this->assertSame(3, Quiz::whereNotNull('learning_material_id')->count());
        $this->assertSame(60, \\App\\Models\\QuizQuestion::count());
    }
}
