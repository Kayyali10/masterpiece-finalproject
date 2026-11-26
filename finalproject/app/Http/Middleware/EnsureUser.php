<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

class EnsureUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !($request->user() instanceof User)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. User access only.'
            ], 403);
        }
        return $next($request);
    }
}