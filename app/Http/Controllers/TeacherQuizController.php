<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherQuizController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Quiz::query()->with('material:id,title')->withCount('questions')->latest('updated_at');
        if ($request->filled('stage')) {
            $query->where('stage', $request->integer('stage'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->string('search')->toString().'%');
        }

        return response()->json([
            'quizzes' => $query->orderBy('stage')->paginate(20)->through(fn (Quiz $quiz) => $this->summary($quiz)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'stage' => ['required', 'integer', 'between:1,3'],
            'learning_material_id' => ['nullable', 'integer', 'exists:learning_materials,id'],
            'duration_minutes' => ['required', 'integer', 'between:1,240'],
        ]);

        if (! empty($data['learning_material_id'])) {
            $material = LearningMaterial::findOrFail($data['learning_material_id']);
            abort_unless($material->stage === (int) $data['stage'], 422, 'Stage quiz harus sama dengan stage materi terkait.');
        }

        $quiz = Quiz::create([
            ...$data,
            'created_by' => $request->user()->id,
            'status' => 'draft',
        ]);

        return response()->json(['message' => 'Quiz berhasil dibuat sebagai draft.', 'quiz' => $this->summary($quiz)], 201);
    }

    public function show(Quiz $quiz): JsonResponse
    {
        $quiz->load(['material:id,title', 'questions.options']);

        return response()->json([
            'quiz' => [
                ...$this->summary($quiz),
                'description' => $quiz->description,
                'duration_minutes' => $quiz->duration_minutes,
                'questions' => $quiz->questions->map(fn ($question) => [
                    'id' => $question->id,
                    'question' => $question->question,
                    'points' => $question->points,
                    'explanation' => $question->explanation,
                    'position' => $question->position,
                    'options' => $question->options->map(fn ($option) => [
                        'id' => $option->id,
                        'label' => $option->label,
                        'is_correct' => $option->is_correct,
                        'position' => $option->position,
                    ])->values(),
                ])->values(),
            ],
        ]);
    }

    public function update(Request $request, Quiz $quiz): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'stage' => ['sometimes', 'required', 'integer', 'between:1,3'],
            'learning_material_id' => ['sometimes', 'nullable', 'integer', 'exists:learning_materials,id'],
            'duration_minutes' => ['sometimes', 'required', 'integer', 'between:1,240'],
        ]);

        if ($quiz->attempts()->exists()
            && (array_key_exists('stage', $data) || array_key_exists('learning_material_id', $data))) {
            abort(409, 'Stage atau materi terkait tidak dapat diubah setelah quiz mulai dikerjakan siswa.');
        }

        $stage = (int) ($data['stage'] ?? $quiz->stage);
        $materialId = array_key_exists('learning_material_id', $data) ? $data['learning_material_id'] : $quiz->learning_material_id;
        if ($materialId) {
            $material = LearningMaterial::findOrFail($materialId);
            abort_unless($material->stage === $stage, 422, 'Stage quiz harus sama dengan stage materi terkait.');
        }

        if ($data === []) {
            return response()->json(['message' => 'Tidak ada perubahan quiz.'], 422);
        }

        $quiz->update($data);
        return response()->json(['message' => 'Quiz berhasil diperbarui.', 'quiz' => $this->summary($quiz->fresh())]);
    }

    public function saveQuestions(Request $request, Quiz $quiz): JsonResponse
    {
        abort_if($quiz->attempts()->exists(), 409, 'Soal tidak dapat diubah setelah quiz mulai dikerjakan siswa. Buat quiz baru untuk versi berikutnya.');

        $data = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:100'],
            'questions.*.question' => ['required', 'string', 'max:2000'],
            'questions.*.points' => ['required', 'integer', 'between:1,1000'],
            'questions.*.explanation' => ['nullable', 'string', 'max:2000'],
            'questions.*.options' => ['required', 'array', 'min:2', 'max:6'],
            'questions.*.options.*.label' => ['required', 'string', 'max:500'],
            'questions.*.options.*.is_correct' => ['required', 'boolean'],
        ]);

        foreach ($data['questions'] as $index => $question) {
            $correctCount = collect($question['options'])->where('is_correct', true)->count();
            abort_unless($correctCount === 1, 422, 'Setiap soal harus memiliki tepat satu jawaban benar. Soal '.($index + 1).'.');
        }

        DB::transaction(function () use ($quiz, $data): void {
            $quiz->questions()->delete();
            foreach ($data['questions'] as $questionIndex => $questionData) {
                $question = $quiz->questions()->create([
                    'question' => $questionData['question'],
                    'points' => $questionData['points'],
                    'explanation' => $questionData['explanation'] ?? null,
                    'position' => $questionIndex + 1,
                ]);
                foreach ($questionData['options'] as $optionIndex => $optionData) {
                    $question->options()->create([
                        'label' => $optionData['label'],
                        'is_correct' => $optionData['is_correct'],
                        'position' => $optionIndex + 1,
                    ]);
                }
            }
            $quiz->update(['status' => 'draft', 'published_at' => null]);
        });

        return response()->json(['message' => 'Soal quiz berhasil disimpan sebagai draft.', 'question_count' => count($data['questions'])]);
    }

    public function publish(Quiz $quiz): JsonResponse
    {
        $questions = $quiz->questions()->withCount(['options', 'options as correct_options_count' => fn ($query) => $query->where('is_correct', true)])->get();
        abort_unless($questions->isNotEmpty(), 422, 'Tambahkan minimal satu soal sebelum menerbitkan quiz.');
        foreach ($questions as $question) {
            abort_unless($question->options_count >= 2 && $question->correct_options_count === 1, 422, 'Setiap soal harus memiliki minimal dua pilihan dan tepat satu jawaban benar.');
        }

        if ($quiz->learning_material_id) {
            $material = LearningMaterial::findOrFail($quiz->learning_material_id);
            abort_unless($material->status === 'published' && $material->conversion_status === 'ready', 422, 'Terbitkan materi terkait terlebih dahulu.');
        }

        $quiz->update(['status' => 'published', 'published_at' => now()]);
        return response()->json(['message' => 'Quiz berhasil diterbitkan.', 'quiz' => $this->summary($quiz->fresh())]);
    }

    public function unpublish(Quiz $quiz): JsonResponse
    {
        $quiz->update(['status' => 'draft', 'published_at' => null]);
        return response()->json(['message' => 'Quiz dikembalikan menjadi draft.', 'quiz' => $this->summary($quiz->fresh())]);
    }

    public function destroy(Quiz $quiz): JsonResponse
    {
        abort_if($quiz->attempts()->exists(), 409, 'Quiz sudah memiliki riwayat pengerjaan dan tidak dapat dihapus. Jadikan draft untuk menghentikan akses baru.');
        $quiz->delete();
        return response()->json(['message' => 'Quiz berhasil dihapus.']);
    }

    private function summary(Quiz $quiz): array
    {
        return [
            'id' => $quiz->id,
            'title' => $quiz->title,
            'description' => $quiz->description,
            'stage' => $quiz->stage,
            'learning_material_id' => $quiz->learning_material_id,
            'material_title' => $quiz->material?->title,
            'duration_minutes' => $quiz->duration_minutes,
            'status' => $quiz->status,
            'question_count' => $quiz->questions_count ?? $quiz->questions()->count(),
            'published_at' => $quiz->published_at?->toISOString(),
            'updated_at' => $quiz->updated_at?->toISOString(),
        ];
    }
}
