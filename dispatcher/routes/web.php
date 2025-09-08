<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MessageAcknowledgmentController;

Route::get('/', function () {
    return view('welcome');
});

// Message acknowledgment routes
Route::prefix('api/v1')->group(function () {
    Route::post('/messages/acknowledge', [MessageAcknowledgmentController::class, 'acknowledge']);
    Route::get('/messages/queue-status', [MessageAcknowledgmentController::class, 'getQueueStatus']);
});
