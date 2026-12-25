<?php

declare(strict_types=1);

namespace Modules\Shared\Http;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/** The one envelope every endpoint answers with: success, message, data, meta, errors. */
final class ApiResponse
{
    /** @param array<string, mixed> $meta */
    public static function ok(mixed $data = null, ?string $message = null, array $meta = [], int $status = 200): JsonResponse
    {
        return self::send(true, $status, $message, $data, $meta, null);
    }

    public static function created(mixed $data, ?string $message = null): JsonResponse
    {
        return self::ok($data, $message, status: 201);
    }

    /**
     * @param  CursorPaginator<int, mixed>  $page
     * @param  class-string<JsonResource>  $resource
     */
    public static function page(CursorPaginator $page, string $resource): JsonResponse
    {
        return self::ok($resource::collection($page->items()), meta: [
            'per_page' => $page->perPage(),
            'next_cursor' => $page->nextCursor()?->encode(),
            'prev_cursor' => $page->previousCursor()?->encode(),
        ]);
    }

    /**
     * @param  array<string, list<string>>|null  $errors
     * @param  array<string, mixed>  $meta
     */
    public static function error(string $message, int $status, ?array $errors = null, array $meta = []): JsonResponse
    {
        return self::send(false, $status, $message, null, $meta, $errors);
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, list<string>>|null  $errors
     */
    private static function send(bool $success, int $status, ?string $message, mixed $data, array $meta, ?array $errors): JsonResponse
    {
        return new JsonResponse([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'meta' => (object) $meta,
            'errors' => $errors,
        ], $status, options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    }
}
