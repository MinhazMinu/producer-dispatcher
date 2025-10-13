<?php
# API V1 routes

use App\Models\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

// Route::get('/v1/test', function (Request $request) {
//     return   Response::json([
//         'message' => 'api is working'
//     ]);
// });


// Route::post('/v1/authenticate-handler', function (Request $request) {
//     $handler = Handler::where('api_key', $request->api_key)->first();

//     if (!$handler) {
//         return response()->json(['message' => 'Invalid API key'], 401);
//     }

//     $cacheKey = 'handler_token_' . $handler->name;
//     $expiresKey = $cacheKey . '_expires_at';
//     $cachedToken = cache()->get($cacheKey);
//     $cachedExpiresAt = cache()->get($expiresKey);

//     if ($cachedToken && $cachedExpiresAt) {
//         $expiresAt = \Carbon\Carbon::parse($cachedExpiresAt);
//         $remainingMinutes = now()->diffInMinutes($expiresAt, false);

//         // If less than or equal to 10 minutes remain, extend expiry
//         if ($remainingMinutes <= 10) {
//             $newExpiresAt = now()->addHours(24);
//             cache()->put($cacheKey, $cachedToken, $newExpiresAt);
//             cache()->put($expiresKey, $newExpiresAt->toISOString(), $newExpiresAt);

//             return response()->json([
//                 'token' => $cachedToken,
//                 'handler' => $handler->name,
//                 'expires_at' => $newExpiresAt->toISOString(),
//                 'message' => 'Token expiry extended (valid for 24 more hours)',
//                 'from_cache' => true
//             ]);
//         }

//         return response()->json([
//             'token' => $cachedToken,
//             'handler' => $handler->name,
//             'expires_at' => $expiresAt->toISOString(),
//             'message' => 'Token retrieved from cache',
//             'from_cache' => true
//         ]);
//     }

//     // Delete any existing tokens for this handler to avoid accumulation
//     $handler->tokens()->delete();

//     $expiresAt = now()->addHours(24);
//     $token = $handler->createToken($handler->name, ['*'], $expiresAt)->plainTextToken;

//     cache()->put($cacheKey, $token, $expiresAt);
//     cache()->put($expiresKey, $expiresAt->toISOString(), $expiresAt);

//     return response()->json([
//         'token' => $token,
//         'handler' => $handler->name,
//         'expires_at' => $expiresAt->toISOString(),
//         'message' => 'New token created and cached (valid for 24 hours)',
//         'from_cache' => false
//     ]);
// });

Route::post('/v1/handler-message', \App\Http\Controllers\HandlerMessageProducer::class)
    ->middleware('handler_api')
    ->name('handler.message.producer');

// // Test route without middleware for debugging
// Route::post('/v1/handler-message-test', \App\Http\Controllers\HandlerMessageProducer::class)
//     ->name('handler.message.test');

// // Test authentication route
// Route::get('/v1/auth-test', function (Request $request) {
//     return response()->json([
//         'message' => 'Authenticated successfully',
//         'user' => $request->user(),
//         'guard' => config('auth.defaults.guard')
//     ]);
// })->middleware('auth:sanctum');
