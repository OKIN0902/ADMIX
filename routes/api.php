<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\StudentMaterialController;
use App\Http\Controllers\TeacherMaterialController;
use App\Http\Middleware\EnsureStudent;
use App\Http\Middleware\EnsureTeacher;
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

    Route::prefix('teacher')->middleware(EnsureTeacher::class)->group(function () {
        Route::get('/materials', [TeacherMaterialController::class, 'index'])->middleware('throttle:60,1');
        Route::post('/materials', [TeacherMaterialController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/materials/{material}', [TeacherMaterialController::class, 'show'])->whereNumber('material');
        Route::put('/materials/{material}', [TeacherMaterialController::class, 'update'])->whereNumber('material');
        Route::post('/materials/{material}/source', [TeacherMaterialController::class, 'replaceSource'])->whereNumber('material')->middleware('throttle:10,1');
        Route::post('/materials/{material}/publish', [TeacherMaterialController::class, 'publish'])->whereNumber('material');
        Route::post('/materials/{material}/unpublish', [TeacherMaterialController::class, 'unpublish'])->whereNumber('material');
        Route::delete('/materials/{material}', [TeacherMaterialController::class, 'destroy'])->whereNumber('material');
        Route::get('/materials/{material}/slides/{slide}/image', [TeacherMaterialController::class, 'slideImage'])
            ->whereNumber('material')->whereNumber('slide')->name('teacher.materials.slides.image');
        Route::get('/quizzes', [\App\Http\Controllers\TeacherQuizController::class, 'index'])->middleware('throttle:60,1');
        Route::post('/quizzes', [\App\Http\Controllers\TeacherQuizController::class, 'store'])->middleware('throttle:20,1');
        Route::get('/quizzes/{quiz}', [\App\Http\Controllers\TeacherQuizController::class, 'show'])->whereNumber('quiz');
        Route::put('/quizzes/{quiz}', [\App\Http\Controllers\TeacherQuizController::class, 'update'])->whereNumber('quiz');
        Route::put('/quizzes/{quiz}/questions', [\App\Http\Controllers\TeacherQuizController::class, 'saveQuestions'])->whereNumber('quiz');
        Route::post('/quizzes/{quiz}/publish', [\App\Http\Controllers\TeacherQuizController::class, 'publish'])->whereNumber('quiz');
        Route::post('/quizzes/{quiz}/unpublish', [\App\Http\Controllers\TeacherQuizController::class, 'unpublish'])->whereNumber('quiz');
        Route::delete('/quizzes/{quiz}', [\App\Http\Controllers\TeacherQuizController::class, 'destroy'])->whereNumber('quiz');
    });

    Route::prefix('materials')->middleware([EnsureStudent::class, 'throttle:60,1'])->group(function () {
        Route::get('/', [StudentMaterialController::class, 'index']);
        Route::get('/{material}', [StudentMaterialController::class, 'show'])->whereNumber('material')->name('student.materials.show');
        Route::get('/{material}/slides/{slide}/image', [StudentMaterialController::class, 'slideImage'])
            ->whereNumber('material')->whereNumber('slide')->name('student.materials.slides.image');
    });

    Route::prefix('quizzes')->middleware([EnsureStudent::class, 'throttle:60,1'])->group(function () {
        Route::get('/', [\App\Http\Controllers\StudentQuizController::class, 'index']);
        Route::get('/{quiz}', [\App\Http\Controllers\StudentQuizController::class, 'show'])->whereNumber('quiz')->name('student.quizzes.show');
        Route::post('/{quiz}/attempts', [\App\Http\Controllers\StudentQuizController::class, 'start'])->whereNumber('quiz')->middleware('throttle:10,1');
    });

    Route::post('/quiz-attempts/{attempt}/submit', [\App\Http\Controllers\StudentQuizController::class, 'submit'])
        ->middleware(['auth:sanctum', EnsureStudent::class, 'throttle:10,1'])->whereNumber('attempt');
    });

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