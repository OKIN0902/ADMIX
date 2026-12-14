<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SimulationController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    Route::prefix('simulation')->middleware('throttle:30,1')->group(function () {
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

Route::get('/diagnostic', function () {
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