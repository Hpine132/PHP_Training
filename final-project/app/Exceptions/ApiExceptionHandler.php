<?php

namespace App\Exceptions;

use App\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class ApiExceptionHandler
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            static fn (Request $request): bool => self::isApiRequest($request),
        );

        $exceptions->render(static function (BusinessException $e, Request $request): ?JsonResponse {
            return self::isApiRequest($request)
                ? ApiResponse::error($e->getMessage(), $e->getErrorCode(), $e->getStatusCode())
                : null;
        });

        $exceptions->render(static function (ValidationException $e, Request $request): ?JsonResponse {
            return self::isApiRequest($request)
                ? ApiResponse::error($e->getMessage(), 'VALIDATION_ERROR', 422, $e->errors())
                : null;
        });

        $exceptions->render(static function (AuthenticationException $e, Request $request): ?JsonResponse {
            return self::isApiRequest($request)
                ? ApiResponse::error('Unauthenticated.', 'UNAUTHENTICATED', 401)
                : null;
        });

        $exceptions->render(static function (AccessDeniedHttpException $e, Request $request): ?JsonResponse {
            return self::isApiRequest($request)
                ? ApiResponse::error('This action is unauthorized.', 'FORBIDDEN', 403)
                : null;
        });

        $exceptions->render(static function (NotFoundHttpException $e, Request $request): ?JsonResponse {
            return self::isApiRequest($request)
                ? ApiResponse::error('Resource not found.', 'NOT_FOUND', 404)
                : null;
        });

        $exceptions->render(static function (MethodNotAllowedHttpException $e, Request $request): ?JsonResponse {
            return self::isApiRequest($request)
                ? ApiResponse::error('Method not allowed.', 'METHOD_NOT_ALLOWED', 405)
                : null;
        });

        $exceptions->render(static function (TooManyRequestsHttpException $e, Request $request): ?JsonResponse {
            return self::isApiRequest($request)
                ? ApiResponse::error('Too many requests.', 'TOO_MANY_REQUESTS', 429)
                    ->withHeaders($e->getHeaders())
                : null;
        });

        $exceptions->render(static function (Throwable $e, Request $request): ?JsonResponse {
            if (! self::isApiRequest($request)) {
                return null;
            }

            if ($e instanceof HttpExceptionInterface) {
                return ApiResponse::error('Request failed.', 'HTTP_ERROR', $e->getStatusCode())
                    ->withHeaders($e->getHeaders());
            }

            return ApiResponse::error('Server error.', 'SERVER_ERROR', 500);
        });
    }

    private static function isApiRequest(Request $request): bool
    {
        return $request->is('api/*') || $request->expectsJson();
    }
}
