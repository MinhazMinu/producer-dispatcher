<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MessageAcknowledgmentController;
use App\Http\Controllers\RedisViewController;
use App\Http\Controllers\TestingController;

// Edge case testing routes
Route::post('/redis-dashboard/run-edge-cases', [RedisViewController::class, 'runEdgeCases'])->name('redis.runEdgeCases');
Route::post('/redis-dashboard/run-edge-case/{case}', [RedisViewController::class, 'runEdgeCase'])->name('redis.runEdgeCase');

Route::get('/', function () {
    return view('welcome');
});

// // Message acknowledgment routes
// Route::prefix('api/v1')->group(function () {
//     Route::post('/messages/acknowledge', [MessageAcknowledgmentController::class, 'acknowledge']);
//     Route::get('/messages/queue-status', [MessageAcknowledgmentController::class, 'getQueueStatus']);
// });


// Redis Dashboard routes
Route::get('/redis-dashboard', [RedisViewController::class, 'index'])->name('redis.dashboard');
Route::get('/redis-dashboard/agents/{status}', [RedisViewController::class, 'agentsByStatus'])->name('redis.agents.status');
Route::post('/redis-dashboard/flushdb', [RedisViewController::class, 'flushdb'])->name('redis.flushdb');
Route::post('/redis-dashboard/import-agents', [RedisViewController::class, 'importAgents'])->name('redis.importAgents');

// Testing Dashboard routes
Route::get('/testing-dashboard', [TestingController::class, 'index'])->name('testing.dashboard');
Route::get('/testing-dashboard/debug-files', [TestingController::class, 'debugFiles'])->name('testing.debugFiles');
Route::post('/testing-dashboard/run-all', [TestingController::class, 'runAllTests'])->name('testing.runAll');
Route::post('/testing-dashboard/run-test', [TestingController::class, 'runTest'])->name('testing.runTest');
Route::post('/testing-dashboard/get-arguments', [TestingController::class, 'getCommandArguments'])->name('testing.getArguments');
Route::get('/testing-dashboard/view-log', [TestingController::class, 'viewLog'])->name('testing.viewLog');
Route::post('/testing-dashboard/clear-log', [TestingController::class, 'clearLog'])->name('testing.clearLog');

// Legacy route for backward compatibility
Route::get('/redis-data', [RedisViewController::class, 'index']);



Route::get('/session-test', function () {
    session(['hello' => 'world']);
    return session()->all();
});



Route::get('/debug-session', function () {
    session(['test' => 'hello']);

    return response()->json([
        'middleware' => request()->route()?->gatherMiddleware(),
        'session_driver' => config('session.driver'),
        'session_started' => app('session')->isStarted(),
        'session_id' => session()->getId(),
        'has_session' => request()->hasSession(),
        'session_data' => session()->all(),
    ]);
});





Route::get('/cookie-test', function () {
    session(['x' => time()]);

    return response("OK")->withCookie(
        cookie('debug_cookie', '12345', 10)
    );
});


Route::get('/cookie-prove', function () {
    header('X-Test: 1');

    setcookie('native_cookie', '12345', time()+600, '/');

    return 'OK';
});