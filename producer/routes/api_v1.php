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

    // Check cache first for existing valid token
    $cacheKey = 'handler_token_' . $handler->id;
    $cachedToken = cache()->get($cacheKey);

    if ($cachedToken) {
        return response()->json([
            'token' => $cachedToken,
            'expires_at' => now()->addHours(24)->toISOString(),
            'message' => 'Token retrieved from cache (valid for 24 hours)',
            'from_cache' => true
        ]);
    }

    // Delete any existing tokens for this handler to avoid accumulation
    $handler->tokens()->delete();

    // Create a NEW token with longer expiration (e.g., 24 hours)
    $token = $handler->createToken('client-token', ['*'], now()->addHours(24))->plainTextToken;

    // Cache the token for 24 hours
    cache()->put($cacheKey, $token, now()->addHours(24));

    return response()->json([
        'token' => $token,
        'expires_at' => now()->addHours(24)->toISOString(),
        'message' => 'New token created and cached (valid for 24 hours)',
        'from_cache' => false
    ]);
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
