<?php

declare(strict_types=1);

namespace Modules\Shared\Http;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Shared\Domain\ValueObjects\GeoPoint;
use Modules\Shared\Domain\ValueObjects\Phone;

/**
 * Base of every request. Access is decided by route middleware and owner-scoped queries;
 * a request only cleans and validates input.
 */
abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    abstract public function rules(): array;

    /** One set of field names for the whole platform, so "city" is worded the same in every form. */
    public function attributes(): array
    {
        /** @var array<string, string> $names */
        $names = __('shared::fields');

        return $names;
    }

    /**
     * Validated input with a map pin turned into a GeoPoint.
     *
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        $fields = $this->validated();

        if (array_key_exists('location', $fields)) {
            $fields['location'] = GeoPoint::fromArray($fields['location']);
        }

        return $fields;
    }

    protected function normalizePhone(string ...$fields): void
    {
        foreach ($fields as $field) {
            if (is_string($phone = $this->input($field))) {
                $this->merge([$field => Phone::normalize($phone)]);
            }
        }
    }

    /** @return list<string> */
    protected function phoneRules(): array
    {
        return ['string', 'regex:'.Phone::PATTERN];
    }
}
