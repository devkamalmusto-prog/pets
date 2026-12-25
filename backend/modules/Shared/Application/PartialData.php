<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

/**
 * Validated fields of a partial update. Only the fields that were sent are present,
 * so "not sent" and "cleared" stay different.
 */
abstract readonly class PartialData
{
    /** @param array<string, mixed> $values */
    final public function __construct(protected array $values) {}

    public function has(string $field): bool
    {
        return array_key_exists($field, $this->values);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->values;
    }
}
