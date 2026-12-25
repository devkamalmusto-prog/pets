<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

use RuntimeException;

/** A business rule said no. The renderer turns it into the unified error envelope. */
final class BusinessException extends RuntimeException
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
