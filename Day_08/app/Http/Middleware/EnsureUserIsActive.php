<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->isActive()) {
            return ApiResponse::error(
                message: 'Your account is inactive.',
                errorCode: 'USER_INACTIVE',
                status: 403,
            );
        }

        return $next($request);
    }
}
