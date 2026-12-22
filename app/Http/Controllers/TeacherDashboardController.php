<?php

namespace App\Http\Controllers;

use App\Models\SimulationSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class TeacherDashboardController extends Controller
{
    public function overview(): JsonResponse
    {
        $students = User::where('role', 'murid')->orderBy('name')->get(['id', 'name']);
        $snapshots = $this->snapshots($students);
        $rows = $students->map(fn (User $student) => $this->studentRow($student, $snapshots[$student->id] ?? null));
        $progressCounts = $rows->countBy('progress_key');

        return response()->json([
            'summary' => [
                'total_students' => $students->count(),
                'completed_all_stages' => $progressCounts->get('completed', 0),
                'currently_playing' => $rows->whereNotIn('progress_key', ['not_started', 'completed'])->count(),
                'not_started' => $progressCounts->get('not_started', 0),
            ],
            'progress_distribution' => [
                'not_started' => $progressCounts->get('not_started', 0),
                'stage_1' => $progressCounts->get('stage_1', 0),
                'stage_2' => $progressCounts->get('stage_2', 0),
                'stage_3' => $progressCounts->get('stage_3', 0),
                'completed' => $progressCounts->get('completed', 0),
            ],
            'average_stars' => [
                'stage_1' => $this->average($rows->pluck('stage1_stars')),
                'stage_2' => $this->average($rows->pluck('stage2_stars')),
                'stage_3' => $this->average($rows->pluck('stage3_stars')),
            ],
            'recent_students' => $rows->sortByDesc('latest_session_id')->take(5)->values(),
        ]);
    }

    public function students(Request $request): JsonResponse
    {
        $query = User::where('role', 'murid')->orderBy('name');
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where('name', 'like', '%'.$search.'%');
        }

        // Progress is derived from each student's latest simulation and its
        // Stage 2/3 assessment records, so filter before paginating.
        $allStudents = $query->get(['id', 'name']);
        $snapshots = $this->snapshots($allStudents);
        $rows = $allStudents->map(fn (User $student) => $this->studentRow($student, $snapshots[$student->id] ?? null));

        if ($request->filled('progress')) {
            $wanted = $request->string('progress')->toString();
            $rows = $rows->where('progress_key', $wanted)->values();
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $page = max($request->integer('page', 1), 1);
        $total = $rows->count();
        $lastPage = max((int) ceil($total / $perPage), 1);

        return response()->json([
            'students' => $rows->forPage($page, $perPage)->values(),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
            ],
        ]);
    }

    public function results(Request $request): JsonResponse
    {
        $studentsResponse = $this->students($request);
        $students = $studentsResponse->getData(true)['students'];
        $all = User::where('role', 'murid')->get(['id', 'name']);
        $snapshots = $this->snapshots($all);
        $rows = $all->map(fn (User $student) => $this->studentRow($student, $snapshots[$student->id] ?? null));

        return response()->json([
            'summary' => [
                'stage_1' => ['average_stars' => $this->average($rows->pluck('stage1_stars')), 'students_scored' => $rows->whereNotNull('stage1_stars')->count()],
                'stage_2' => ['average_stars' => $this->average($rows->pluck('stage2_stars')), 'students_scored' => $rows->whereNotNull('stage2_stars')->count()],
                'stage_3' => ['average_stars' => $this->average($rows->pluck('stage3_stars')), 'students_scored' => $rows->whereNotNull('stage3_stars')->count()],
            ],
            'students' => $students,
        ]);
    }

    private function snapshots(EloquentCollection $students): array
    {
        $ids = $students->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        $latestIds = SimulationSession::whereIn('user_id', $ids)
            ->selectRaw('MAX(id) as id')
            ->groupBy('user_id')
            ->pluck('id');

        return SimulationSession::with(['messages' => fn ($query) => $query
            ->whereIn('kind', ['logbook', 'letter'])
            ->orderBy('id')])
            ->whereIn('id', $latestIds)
            ->get()
            ->keyBy('user_id')
            ->all();
    }

    private function studentRow(User $student, ?SimulationSession $session): array
    {
        $logbook = $session?->messages->where('kind', 'logbook')->last();
        $letter = $session?->messages->where('kind', 'letter')->last();

        $stage1 = $session && $session->status === 'passed' ? $session->stars : null;
        $stage2 = $logbook?->result['stars'] ?? null;
        $stage3 = $letter?->result['stars'] ?? null;

        if (($letter?->result['completed'] ?? false) === true) {
            $progressKey = 'completed';
            $progress = 'Selesai Stage 3';
        } elseif (($logbook?->result['can_open_stage_3'] ?? false) === true) {
            $progressKey = 'stage_3';
            $progress = 'Sedang Stage 3';
        } elseif ($session && $session->status === 'passed') {
            $progressKey = 'stage_2';
            $progress = 'Sedang Stage 2';
        } elseif ($session) {
            $progressKey = 'stage_1';
            $progress = 'Sedang Stage 1';
        } else {
            $progressKey = 'not_started';
            $progress = 'Belum Bermain';
        }

        return [
            'id' => $student->id,
            'name' => $student->name,
            'progress_key' => $progressKey,
            'progress' => $progress,
            'stage1_stars' => $stage1,
            'stage2_stars' => $stage2,
            'stage3_stars' => $stage3,
            'latest_session_id' => $session?->id,
        ];
    }

    private function average(Collection $scores): float
    {
        $valid = $scores->filter(fn ($score) => $score !== null)->map(fn ($score) => (float) $score);
        return $valid->isEmpty() ? 0.0 : round($valid->avg(), 2);
    }
}
