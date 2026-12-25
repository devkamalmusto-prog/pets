<?php

declare(strict_types=1);

namespace Modules\Control\Http\Requests;

use Closure;
use Illuminate\Validation\Rule;
use Modules\Shared\Application\Words\EditedWords;
use Modules\Shared\Application\Words\WordCatalogue;
use Modules\Shared\Http\ApiRequest;

final class SaveWordRequest extends ApiRequest
{
    public function rules(): array
    {
        /** @var list<string> $locales */
        $locales = config('app.supported_locales');

        return [
            'scope' => ['required', Rule::in([EditedWords::SCREENS, EditedWords::API])],
            'key' => ['required', 'string', 'max:160', 'regex:/^[\w-]+(::)?[\w.-]+$/', $this->input('scope') === EditedWords::API ? $this->known() : 'string'],
            'value' => ['required', 'array:'.implode(',', $locales)],
            'value.*' => ['nullable', 'string', 'max:2000', $this->input('scope') === EditedWords::API ? $this->samePlaces() : $this->closedBraces()],
        ];
    }

    private function known(): Closure
    {
        return function (string $attribute, mixed $key, Closure $fail): void {
            if (! isset(app(WordCatalogue::class)->all()[$key])) {
                $fail('control::errors.unknown_word')->translate();
            }
        };
    }

    /** A message may leave a name out, but it cannot ask for one that does not exist. */
    private function samePlaces(): Closure
    {
        return function (string $attribute, mixed $text, Closure $fail): void {
            $original = app(WordCatalogue::class)->all()[$this->input('key')] ?? [];
            $extra = array_diff(WordCatalogue::places((string) $text), WordCatalogue::places(implode(' ', $original)));

            if ($extra !== []) {
                $fail('control::errors.unknown_place')->translate(['place' => implode(' ', $extra)]);
            }
        };
    }

    private function closedBraces(): Closure
    {
        return function (string $attribute, mixed $text, Closure $fail): void {
            if (preg_match('/[{}]/', (string) preg_replace('/\{\w+\}/', '', (string) $text))) {
                $fail('control::errors.broken_place')->translate();
            }
        };
    }
}
