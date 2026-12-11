<?php

namespace App\Http\Middleware;

use App\Exceptions\InactiveUserException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->isActive()) {
            throw new InactiveUserException();
        }

        return $next($request);
    }
}
