<?php
# API V1 routes

use App\Models\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

Route::get('/v1/test', function (Request $request) {
    return   Response::json([
        'message' => 'api is working'
    ]);
});

Route::post('/v1/authenticate-handler', function (Request $request) {
    $handler = Handler::where('api_key', $request->api_key)->first();

    if (!$handler) {
        return response()->json(['message' => 'Invalid API key'], 401);
    }

    $token = $handler->createToken('client-token' . $request->api_key)->plainTextToken;

    return response()->json(['token' => $token]);
});
//
Route::post('/v1/handler-message', \App\Http\Controllers\HandlerMessageProducer::class)
    ->middleware('auth:sanctum')
    ->name('handler.message.producer');

// Test route without middleware for debugging
Route::post('/v1/handler-message-test', \App\Http\Controllers\HandlerMessageProducer::class)
    ->name('handler.message.test');

// Test authentication route
Route::get('/v1/auth-test', function (Request $request) {
    return response()->json([
        'message' => 'Authenticated successfully',
        'user' => $request->user(),
        'guard' => config('auth.defaults.guard')
    ]);
})->middleware('auth:sanctum');
