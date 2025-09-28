<?php

namespace App\Http\Middleware;

use App\Models\Handler;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandlerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        if (!$request->has('api_key')) {
            return response()->json(['message' => 'Invalid API key'], 401);
        }

        $handler = Handler::where('api_key', $request->api_key)->first();

        if (!$handler) {
            return response()->json(['message' => 'Invalid API key'], 401);
        }

        return $next($request);
    }
}
