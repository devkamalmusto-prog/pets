<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;
use Modules\Tags\Domain\Look;

final class SaveDesignRequest extends ApiRequest
{
    private const string HEX = 'regex:/^#[0-9a-f]{6}$/i';

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'shape' => ['required', Rule::in(Look::SHAPES)],
            'dots' => ['required', Rule::in(Look::DOTS)],
            'corners' => ['required', Rule::in(Look::CORNERS)],
            'center' => ['required', Rule::in(Look::CENTERS)],
            'ink' => ['bail', 'required', self::HEX, $this->scannable()],
            'paper' => ['bail', 'required', self::HEX],
            'accent' => ['required', self::HEX],
            'caption' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array{name: string, look: array<string, string|null>} */
    public function design(): array
    {
        $fields = $this->validated();

        return ['name' => $fields['name'], 'look' => ['caption' => null, ...Arr::except($fields, 'name')]];
    }

    /** A pretty code that no camera can read is worse than none. */
    private function scannable(): Closure
    {
        return function (string $attribute, string $ink, Closure $fail): void {
            $paper = (string) $this->input('paper');
            if (preg_match('/^#[0-9a-f]{6}$/i', $paper) === 1 && ! Look::canBeScanned($ink, $paper)) {
                $fail(__('tags::errors.low_contrast'));
            }
        };
    }
}
