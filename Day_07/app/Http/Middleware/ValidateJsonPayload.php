<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateJsonPayload
{
    public function handle(Request $request, Closure $next): Response
    {
        $content = trim($request->getContent());

        if ($content !== '' && $request->isJson()) {
            $decoded = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid JSON payload: '.(json_last_error() !== JSON_ERROR_NONE ? json_last_error_msg() : 'Expected a JSON object.'),
                    'data'    => null,
                ], 400);
            }
        }

        return $next($request);
    }
}
