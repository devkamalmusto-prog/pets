<?php

declare(strict_types=1);

namespace Modules\Shared\Http;

/** Query string shared by every list: search text, filters, deleted items and paging. */
class ListRequest extends ApiRequest
{
    public const int PER_PAGE = 20;

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:80'],
            'trashed' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'max:40'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
            'cursor' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', self::PER_PAGE);
    }

    public function term(): ?string
    {
        $term = trim((string) $this->input('q'));

        return $term === '' ? null : $term;
    }

    public function trashed(): bool
    {
        return $this->boolean('trashed');
    }
}
