<?php

declare(strict_types=1);

namespace App\Http\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ApiExceptionRenderer
{
    public function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        $requestId = (string) ($request->attributes->get('request_id') ?: Str::ulid());

        if ($e instanceof ValidationException) {
            return $this->envelope(
                code: 'validation_failed',
                message: $e->getMessage() ?: 'The given data was invalid.',
                status: 422,
                requestId: $requestId,
                details: $e->errors(),
            );
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return $this->envelope(
                code: 'not_found',
                message: 'Resource not found.',
                status: 404,
                requestId: $requestId,
            );
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return $this->envelope(
                code: 'method_not_allowed',
                message: 'Method not allowed.',
                status: 405,
                requestId: $requestId,
            );
        }

        if ($e instanceof AuthenticationException) {
            return $this->envelope(
                code: 'unauthenticated',
                message: 'Unauthenticated.',
                status: 401,
                requestId: $requestId,
            );
        }

        if ($e instanceof AuthorizationException) {
            return $this->envelope(
                code: 'forbidden',
                message: $e->getMessage() ?: 'Forbidden.',
                status: 403,
                requestId: $requestId,
            );
        }

        if ($e instanceof ThrottleRequestsException) {
            return $this->envelope(
                code: 'rate_limited',
                message: 'Too many requests.',
                status: 429,
                requestId: $requestId,
                headers: $e->getHeaders(),
            );
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return $this->envelope(
                code: match ($status) {
                    400 => 'bad_request',
                    403 => 'forbidden',
                    404 => 'not_found',
                    409 => 'conflict',
                    410 => 'gone',
                    413 => 'payload_too_large',
                    415 => 'unsupported_media_type',
                    default => 'http_error',
                },
                message: $e->getMessage() ?: 'Request error.',
                status: $status,
                requestId: $requestId,
                headers: $e->getHeaders(),
            );
        }

        $message = config('app.debug')
            ? ($e->getMessage() ?: 'Server error.')
            : 'An unexpected error occurred.';

        return $this->envelope(
            code: 'server_error',
            message: $message,
            status: 500,
            requestId: $requestId,
        );
    }

    /**
     * @param  array<string, mixed>|null  $details
     * @param  array<string, string>  $headers
     */
    private function envelope(
        string $code,
        string $message,
        int $status,
        string $requestId,
        ?array $details = null,
        array $headers = [],
    ): JsonResponse {
        $error = [
            'code' => $code,
            'message' => $message,
            'status' => $status,
            'request_id' => $requestId,
        ];

        if ($details !== null) {
            $error['details'] = $details;
        }

        return response()->json(['error' => $error], $status, array_merge($headers, [
            'X-Request-Id' => $requestId,
        ]));
    }
}
