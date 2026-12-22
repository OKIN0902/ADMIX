<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GuestLearningController extends Controller
{
    private function material(int $id): LearningMaterial
    {
        return LearningMaterial::published()->findOrFail($id);
    }

    private function version(LearningMaterial $material): string
    {
        return hash('sha256', $material->source_path.'|'.$material->slide_count);
    }

    private function readingKey(string $token): string
    {
        return 'guest-reading:'.hash('sha256', $token);
    }

    private function reading(Request $request, LearningMaterial $material, bool $completed = false): array
    {
        $data = $request->validate(['reading_token' => ['required', 'string', 'size:64']]);
        $key = $this->readingKey($data['reading_token']);
        $state = Cache::get($key);
        abort_unless(is_array($state) && $state['material_id'] === $material->id
            && $state['version'] === $this->version($material), 409, 'Sesi membaca berakhir atau materi berubah. Buka ulang materi.');
        abort_if($completed && $state['page'] !== $state['total'], 403, 'Baca seluruh slide secara berurutan terlebih dahulu.');
        return [$key, $state];
    }

    private function quizzes(LearningMaterial $material)
    {
        return $material->quizzes()->where('status', 'published')->whereHas('questions');
    }

    public function startReading(int $material): JsonResponse
    {
        $record = $this->material($material);
        $record->load('slides');
        $total = $record->slides->count();
        abort_unless($total > 0 && $total === $record->slide_count, 409, 'Slide belum siap.');
        abort_unless($record->slides->pluck('slide_number')->map(fn ($n) => (int) $n)->all() === range(1, $total), 409, 'Urutan slide tidak valid.');
        $token = Str::random(64);
        Cache::put($this->readingKey($token), [
            'material_id' => $record->id, 'version' => $this->version($record), 'page' => 0, 'total' => $total,
        ], now()->addHours(4));

        return response()->json([
            'reading_token' => $token,
            'slides' => $record->slides->map(fn ($slide) => [
                'slide_number' => $slide->slide_number,
                'image_url' => route('student.materials.slides.image', [$record, $slide]),
            ])->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function advance(Request $request, int $material): JsonResponse
    {
        $record = $this->material($material);
        $data = $request->validate(['page' => ['required', 'integer', 'min:1']]);
        [$key] = $this->reading($request, $record);
        return Cache::lock($key.':lock', 10)->block(3, function () use ($request, $material, $data) {
            $record = $this->material($material);
            [$key, $state] = $this->reading($request, $record);
            $page = (int) $data['page'];
            abort_if($page > $state['page'] + 1 || $page > $state['total'], 422, 'Slide harus dibaca secara berurutan.');
            $state['page'] = max($page, $state['page']);
            Cache::put($key, $state, now()->addHours(4));
            $complete = $state['page'] === $state['total'];
            return response()->json([
                'page' => $state['page'], 'completed' => $complete,
                'practice_available' => $complete && $this->quizzes($record)->exists(),
            ])->header('Cache-Control', 'no-store');
        });
    }

    public function practice(Request $request, int $material): JsonResponse
    {
        $record = $this->material($material);
        $this->reading($request, $record, true);
        return response()->json(['quizzes' => $this->quizzes($record)->withCount('questions')->orderBy('id')->get()
            ->map(fn ($quiz) => ['id' => $quiz->id, 'title' => $quiz->title,
                'duration_minutes' => $quiz->duration_minutes, 'question_count' => $quiz->questions_count])])
            ->header('Cache-Control', 'no-store');
    }

    private function quiz(LearningMaterial $material, int $id): Quiz
    {
        return $this->quizzes($material)->with('questions.options')->findOrFail($id);
    }

    private function quizVersion(Quiz $quiz): string
    {
        // Includes options and correct answers, so any edit invalidates the attempt.
        return hash('sha256', json_encode([$quiz->title, $quiz->duration_minutes, $quiz->published_at, $quiz->questions->toArray()], JSON_THROW_ON_ERROR));
    }

    public function startQuiz(Request $request, int $material, int $quiz): JsonResponse
    {
        $record = $this->material($material);
        [$readingKey, $state] = $this->reading($request, $record, true);
        $recordQuiz = $this->quiz($record, $quiz);
        $token = Str::random(64);
        $expires = now()->addMinutes($recordQuiz->duration_minutes);
        Cache::put($readingKey, $state, now()->addHours(5));
        Cache::put('guest-quiz:'.hash('sha256', $token), [
            'reading_key' => $readingKey, 'quiz_id' => $quiz, 'version' => $this->quizVersion($recordQuiz),
            'expires' => $expires->timestamp,
        ], $expires->copy()->addMinutes(10));

        return response()->json([
            'attempt_token' => $token, 'duration_seconds' => $recordQuiz->duration_minutes * 60,
            'quiz' => [
                'id' => $recordQuiz->id, 'title' => $recordQuiz->title,
                'questions' => $recordQuiz->questions->map(fn ($question) => [
                    'id' => $question->id, 'question' => $question->question, 'points' => $question->points,
                    'options' => $question->options->map(fn ($option) => ['id' => $option->id, 'label' => $option->label])->values(),
                ])->values(),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function submitQuiz(Request $request, int $material, int $quiz): JsonResponse
    {
        $data = $request->validate([
            'attempt_token' => ['required', 'string', 'size:64'],
            'answers' => ['required', 'array', 'min:1', 'max:100'],
            'answers.*.question_id' => ['required', 'integer', 'distinct'],
            'answers.*.option_id' => ['required', 'integer'],
        ]);
        $key = 'guest-quiz:'.hash('sha256', $data['attempt_token']);
        return Cache::lock($key.':lock', 10)->block(3, function () use ($request, $material, $quiz, $data, $key) {
            $record = $this->material($material);
            [$readingKey] = $this->reading($request, $record, true);
            $recordQuiz = $this->quiz($record, $quiz);
            $attempt = Cache::get($key);
            abort_unless(is_array($attempt) && $attempt['reading_key'] === $readingKey
                && $attempt['quiz_id'] === $quiz && $attempt['version'] === $this->quizVersion($recordQuiz),
                409, 'Sesi latihan telah berakhir atau quiz berubah. Mulai latihan baru.');
            if (isset($attempt['result'])) {
                return response()->json(['result' => $attempt['result']])->header('Cache-Control', 'no-store');
            }
            abort_if(now()->timestamp >= $attempt['expires'], 422, 'Waktu pengerjaan telah berakhir.');
            $questions = $recordQuiz->questions->keyBy('id');
            abort_unless(count($data['answers']) === $questions->count(), 422, 'Semua soal wajib dijawab.');
            $score = 0;
            $correct = 0;
            $review = [];
            foreach ($data['answers'] as $answer) {
                $question = $questions->get((int) $answer['question_id']);
                $option = $question?->options->firstWhere('id', (int) $answer['option_id']);
                abort_unless($option, 422, 'Pilihan tidak sesuai dengan soal.');
                $correctOption = $question->options->firstWhere('is_correct', true);
                $review[] = [
                    'question_id' => $question->id,
                    'selected_option_id' => $option->id,
                    'correct_option_id' => $correctOption?->id,
                    'is_correct' => (bool) $option->is_correct,
                    'explanation' => $question->explanation ?? '',
                ];
                if ($option->is_correct) {
                    $score += $question->points;
                    $correct++;
                }
            }
            $attempt['result'] = ['score' => $score, 'max_score' => $questions->sum('points'),
                'correct_answers' => $correct, 'total_questions' => $questions->count(),
                'review' => $review,
                'elapsed_seconds' => max(0, $recordQuiz->duration_minutes * 60 - ($attempt['expires'] - now()->timestamp))];
            Cache::put($key, $attempt, now()->addMinutes(10));
            return response()->json(['result' => $attempt['result']])->header('Cache-Control', 'no-store');
        });
    }
}
