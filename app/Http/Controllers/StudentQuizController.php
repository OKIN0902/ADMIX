<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentQuizController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Quiz::where('status', 'published')->where(function ($query) {
            $query->whereNull('learning_material_id')->orWhereHas('material', fn ($material) => $material->where('status', 'published')->where('conversion_status', 'ready'));
        })->with('material:id,title')->withCount('questions')->orderBy('stage')->orderBy('id');

        if ($request->filled('stage')) {
            $query->where('stage', $request->integer('stage'));
        }
        if ($request->filled('material_id')) {
            $query->where('learning_material_id', $request->integer('material_id'));
        }

        return response()->json([
            'quizzes' => $query->get()->map(fn (Quiz $quiz) => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'stage' => $quiz->stage,
                'learning_material_id' => $quiz->learning_material_id,
                'material_title' => $quiz->material?->title,
                'duration_minutes' => $quiz->duration_minutes,
                'question_count' => $quiz->questions_count,
                'detail_url' => route('student.quizzes.show', $quiz),
            ]),
        ]);
    }

    public function show(Quiz $quiz): JsonResponse
    {
        abort_unless($quiz->status === 'published', 404);
        if ($quiz->learning_material_id) {
            abort_unless($quiz->material()->where('status', 'published')->where('conversion_status', 'ready')->exists(), 404);
        }
        $quiz->load('questions.options');

        return response()->json([
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'stage' => $quiz->stage,
                'duration_minutes' => $quiz->duration_minutes,
                'questions' => $quiz->questions->map(fn ($question) => [
                    'id' => $question->id,
                    'question' => $question->question,
                    'points' => $question->points,
                    'position' => $question->position,
                    'options' => $question->options->map(fn ($option) => [
                        'id' => $option->id,
                        'label' => $option->label,
                        'position' => $option->position,
                    ])->values(),
                ])->values(),
            ],
        ]);
    }

    public function start(Request $request, Quiz $quiz): JsonResponse
    {
        abort_unless($quiz->status === 'published', 404);
        if ($quiz->learning_material_id) {
            abort_unless($quiz->material()->where('status', 'published')->where('conversion_status', 'ready')->exists(), 404);
        }
        abort_unless($quiz->questions()->exists(), 422, 'Quiz belum memiliki soal.');

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $request->user()->id,
            'status' => 'in_progress',
            'started_at' => now(),
            'total_questions' => $quiz->questions()->count(),
            'max_score' => $quiz->questions()->sum('points'),
        ]);

        return response()->json([
            'message' => 'Pengerjaan quiz dimulai.',
            'attempt' => [
                'id' => $attempt->id,
                'quiz_id' => $quiz->id,
                'started_at' => $attempt->started_at->toISOString(),
                'duration_minutes' => $quiz->duration_minutes,
                'expires_at' => $attempt->started_at->copy()->addMinutes($quiz->duration_minutes)->toISOString(),
                'total_questions' => $attempt->total_questions,
                'max_score' => $attempt->max_score,
            ],
        ], 201);
    }

    public function submit(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1', 'max:100'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.option_id' => ['required', 'integer'],
        ]);

        return DB::transaction(function () use ($request, $attempt, $data): JsonResponse {
            $locked = QuizAttempt::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($attempt->id);
            abort_unless($locked->status === 'in_progress', 409, 'Quiz ini sudah dikumpulkan.');

            $quiz = Quiz::with('questions.options')->findOrFail($locked->quiz_id);
            if (now()->greaterThan($locked->started_at->copy()->addMinutes($quiz->duration_minutes))) {
                $locked->update(['status' => 'expired', 'submitted_at' => now()]);
                return response()->json(['message' => 'Waktu pengerjaan quiz telah berakhir.'], 422);
            }

            $questions = $quiz->questions->keyBy('id');
            $answers = collect($data['answers']);
            $questionIds = $answers->pluck('question_id');

            abort_unless($questionIds->unique()->count() === $questionIds->count(), 422, 'Jawaban untuk soal yang sama dikirim lebih dari sekali.');
            abort_unless($questionIds->count() === $questions->count(), 422, 'Semua soal wajib dijawab.');
            abort_unless($questionIds->every(fn ($id) => $questions->has((int) $id)), 422, 'Ada soal yang bukan bagian dari quiz ini.');

            $score = 0;
            $correct = 0;
            foreach ($answers as $answer) {
                $question = $questions->get((int) $answer['question_id']);
                $option = $question->options->firstWhere('id', (int) $answer['option_id']);
                abort_unless($option, 422, 'Pilihan jawaban tidak sesuai dengan soal.');

                $isCorrect = $option->is_correct;
                $points = $isCorrect ? $question->points : 0;
                $score += $points;
                $correct += (int) $isCorrect;

                $locked->answers()->create([
                    'quiz_question_id' => $question->id,
                    'quiz_option_id' => $option->id,
                    'is_correct' => $isCorrect,
                    'points_awarded' => $points,
                ]);
            }

            $locked->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'score' => $score,
                'max_score' => $quiz->questions->sum('points'),
                'correct_answers' => $correct,
                'total_questions' => $questions->count(),
            ]);

            return response()->json([
                'message' => 'Jawaban quiz berhasil dikumpulkan.',
                'result' => [
                    'attempt_id' => $locked->id,
                    'score' => $score,
                    'max_score' => $locked->max_score,
                    'correct_answers' => $correct,
                    'total_questions' => $locked->total_questions,
                    'submitted_at' => $locked->submitted_at->toISOString(),
                ],
            ]);
        });
    }
}
