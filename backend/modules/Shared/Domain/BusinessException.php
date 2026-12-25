<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/** A business rule said no. The renderer turns it into the unified error envelope; it is an answer, not a fault, so it is never logged. */
final class BusinessException extends RuntimeException implements ShouldntReport
{
    /** @param array<string, mixed> $meta */
    private function __construct(
        public readonly string $key,
        public readonly int $status,
        public readonly ?string $field,
        public readonly array $meta,
    ) {
        parent::__construct($key);
    }

    /**
     * @param  string  $key  translation key of the message; its last segment is the error code
     * @param  string|null  $field  form field the message belongs to
     * @param  array<string, mixed>  $meta
     */
    public static function because(string $key, int $status = 422, ?string $field = null, array $meta = []): self
    {
        return new self($key, $status, $field, $meta);
    }
}
