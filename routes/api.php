<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SimulationController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:3,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    // Development dashboard: teacher access only; no class assignments yet.
    Route::get('/teacher/students', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user()->role === 'teacher', 403);
        abort_unless(app()->environment('local', 'testing') && config('admix.teacher_dashboard_enabled'), 403);
        $students = \App\Models\User::where('role', 'murid')->orderBy('name')
            ->get(['id', 'name'])->map(function ($student) {
                $session = \App\Models\SimulationSession::where('user_id', $student->id)->latest('id')->first();
                $score = function ($kind) use ($session) {
                    return $session?->messages()->where('kind', $kind)->latest('id')->first()?->result['stars'] ?? null;
                };
                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'class' => null,
                    'stage1_stars' => $session && $session->status !== 'active' ? $session->stars : null,
                    'stage2_stars' => $score('logbook'),
                    'stage3_stars' => $score('letter'),
                ];
            });
        return response()->json(['students' => $students]);
    })->middleware('throttle:30,1');

    Route::get('/teacher/cases', [\App\Http\Controllers\TeacherCaseController::class, 'index'])->middleware('throttle:30,1');
    Route::put('/teacher/cases/{code}', [\App\Http\Controllers\TeacherCaseController::class, 'save'])->middleware('throttle:30,1');

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    Route::prefix('simulation')->middleware(['throttle:30,1', \App\Http\Middleware\EnsureStudent::class])->group(function () {
        Route::post('/start', [SimulationController::class, 'start']);
        Route::get('/{session}/status', [SimulationController::class, 'status'])->whereNumber('session');
        Route::post('/{session}/chat', [SimulationController::class, 'chat'])->whereNumber('session');
        Route::post('/{session}/order', [SimulationController::class, 'order'])->whereNumber('session');
        Route::post('/{session}/logbook', [SimulationController::class, 'logbook'])->whereNumber('session');
        Route::post('/{session}/letter', [SimulationController::class, 'letter'])->whereNumber('session');
    });
});

Route::get('/ping', function () {
    return response()->json([
        'message' => 'ADMIX API aktif',
        'server_time' => microtime(true),
    ]);
});

Route::get('/diagnostic', function (\Illuminate\Http\Request $request) {
    abort_unless(config('app.debug') && app()->environment('local', 'testing'), 404);
    $start = microtime(true);

    // Pekerjaan minimal untuk memastikan route berjalan.
    $message = 'ADMIX diagnostic berhasil';

    $execution_ms = round(
        (microtime(true) - $start) * 1000,
        3
    );

    return response()->json([
        'message' => $message,
        'handler_ms' => $execution_ms,
    ]);
});