<?php

declare(strict_types=1);

namespace Modules\Shared\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Shared\Domain\BusinessException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Turns every failure into the same envelope as a success. */
final class ApiExceptionRenderer
{
    private const array MESSAGES = [401, 403, 404, 405, 413, 419, 429, 503];

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => ApiResponse::error(__('shared::errors.validation'), 422, $e->errors(), ['code' => 'validation']),
            $e instanceof BusinessException => $this->business($e),
            $e instanceof AuthenticationException => $this->status(401),
            $e instanceof HttpExceptionInterface => $this->status($e->getStatusCode(), $e->getHeaders()),
            config('app.debug') => null,
            default => $this->status(500),
        };
    }

    private function business(BusinessException $e): JsonResponse
    {
        $message = __($e->key, array_filter($e->meta, is_scalar(...)));

        return ApiResponse::error(
            $message,
            $e->status,
            $e->field ? [$e->field => [$message]] : null,
            ['code' => Str::afterLast($e->key, '.'), ...$e->meta],
        );
    }

    /** @param array<string, string> $headers */
    private function status(int $status, array $headers = []): JsonResponse
    {
        $key = in_array($status, self::MESSAGES, true) ? $status : 500;

        return ApiResponse::error(__("shared::errors.{$key}"), $status, meta: ['code' => "http_{$status}"])->withHeaders($headers);
    }
}
