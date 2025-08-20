<?php
# API V1 routes
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

Route::get('/v1/user', function (Request $request) {
    return   Response::json([
        'message' => 'User data retrieved successfully'
    ]);
});
// ->middleware('auth:sanctum');
