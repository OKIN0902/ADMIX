<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuestLearningController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\StudentMaterialController;
use App\Http\Controllers\TeacherMaterialController;
use App\Http\Controllers\StudentQuizController;
use App\Http\Controllers\TeacherCaseController;
use App\Http\Controllers\TeacherDashboardController;
use App\Http\Controllers\TeacherQuizController;
use App\Http\Middleware\EnsureStudent;
use App\Http\Middleware\EnsureTeacher;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:3,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::prefix('materials')->middleware('throttle:2400,1')->group(function () {
        Route::get('/', [StudentMaterialController::class, 'index']);
        Route::get('/{material}', [StudentMaterialController::class, 'show'])->whereNumber('material')->name('student.materials.show');
        Route::get('/{material}/slides/{slide}/image', [StudentMaterialController::class, 'slideImage'])
            ->whereNumber('material')->whereNumber('slide')->name('student.materials.slides.image');
    Route::post('/{material}/reading', [GuestLearningController::class, 'startReading'])->whereNumber('material');
    Route::post('/{material}/reading/advance', [GuestLearningController::class, 'advance'])->whereNumber('material');
    Route::post('/{material}/reading/practice', [GuestLearningController::class, 'practice'])->whereNumber('material');
    Route::post('/{material}/reading/practice/{quiz}/start', [GuestLearningController::class, 'startQuiz'])->whereNumber('material')->whereNumber('quiz');
    Route::post('/{material}/reading/practice/{quiz}/submit', [GuestLearningController::class, 'submitQuiz'])->whereNumber('material')->whereNumber('quiz');
});


Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('teacher')->middleware(EnsureTeacher::class)->group(function () {
        Route::get('/dashboard', [TeacherDashboardController::class, 'overview'])->middleware('throttle:60,1');
        Route::get('/students', [TeacherDashboardController::class, 'students'])->middleware('throttle:60,1');
        Route::get('/results', [TeacherDashboardController::class, 'results'])->middleware('throttle:60,1');
        Route::get('/cases', [TeacherCaseController::class, 'index'])->middleware('throttle:30,1');
        Route::put('/cases/{code}', [TeacherCaseController::class, 'save'])->middleware('throttle:30,1');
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
        Route::get('/quizzes', [TeacherQuizController::class, 'index'])->middleware('throttle:60,1');
        Route::post('/quizzes', [TeacherQuizController::class, 'store'])->middleware('throttle:20,1');
        Route::get('/quizzes/{quiz}', [TeacherQuizController::class, 'show'])->whereNumber('quiz');
        Route::get('/quizzes/{quiz}/attempts', [TeacherQuizController::class, 'attempts'])->whereNumber('quiz')->middleware('throttle:60,1');
        Route::get('/quizzes/{quiz}/attempts/{attempt}', [TeacherQuizController::class, 'attemptDetail'])->whereNumber('quiz')->whereNumber('attempt')->middleware('throttle:60,1');
        Route::put('/quizzes/{quiz}', [TeacherQuizController::class, 'update'])->whereNumber('quiz');
        Route::put('/quizzes/{quiz}/questions', [TeacherQuizController::class, 'saveQuestions'])->whereNumber('quiz');
        Route::post('/quizzes/{quiz}/publish', [TeacherQuizController::class, 'publish'])->whereNumber('quiz');
        Route::post('/quizzes/{quiz}/unpublish', [TeacherQuizController::class, 'unpublish'])->whereNumber('quiz');
        Route::delete('/quizzes/{quiz}', [TeacherQuizController::class, 'destroy'])->whereNumber('quiz');
    });

    Route::prefix('quizzes')->middleware([EnsureStudent::class, 'throttle:60,1'])->group(function () {
        Route::get('/', [StudentQuizController::class, 'index']);
        Route::get('/{quiz}', [StudentQuizController::class, 'show'])->whereNumber('quiz')->name('student.quizzes.show');
        Route::post('/{quiz}/attempts', [StudentQuizController::class, 'start'])->whereNumber('quiz')->middleware('throttle:10,1');
    });

    Route::post('/quiz-attempts/{attempt}/submit', [StudentQuizController::class, 'submit'])
        ->middleware([EnsureStudent::class, 'throttle:10,1'])->whereNumber('attempt');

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
