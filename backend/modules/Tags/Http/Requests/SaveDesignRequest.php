<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Http\ApiRequest;
use Modules\Tags\Domain\Look;
use Modules\Tags\Domain\QrDesign;

final class SaveDesignRequest extends ApiRequest
{
    private const string HEX = '/^#[0-9a-f]{6}$/i';

    /** Both of them live beside the look, so the files know that they are used. */
    private const array PICTURES = ['picture_id', 'backdrop_id'];

    public function rules(): array
    {
        $color = 'regex:'.self::HEX;
        $picture = $this->pictureRules();

        return [
            'name' => ['required', 'string', 'max:60'],
            'shape' => ['required', Rule::in(Look::SHAPES)],
            'line' => ['sometimes', Rule::in(Look::LINES)],
            'ornament' => ['sometimes', Rule::in(Look::ORNAMENTS)],
            'dots' => ['required', Rule::in(Look::DOTS)],
            'corners' => ['required', Rule::in(Look::CORNERS)],
            'pupils' => ['sometimes', Rule::in(Look::PUPILS)],
            ...array_fill_keys(Look::DARK, ['bail', 'nullable', $color, $this->scannable()]),
            'ink' => ['bail', 'required', $color, $this->scannable()],
            'blend' => ['sometimes', Rule::in(Look::BLENDS)],
            'paper' => ['required', $color],
            'accent' => ['required', $color],
            ...array_fill_keys(['paper_2', 'accent_2', 'lettering'], ['nullable', $color]),
            'center' => ['required', Rule::in(Look::CENTERS)],
            'center_size' => ['sometimes', Rule::in(Look::SIZES)],
            'center_edge' => ['sometimes', Rule::in(Look::EDGES)],
            'veil' => ['sometimes', 'integer', Rule::in(Look::VEILS)],
            'caption' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:40'],
            'picture_id' => ['required_if:center,picture', ...$picture],
            'backdrop_id' => $picture,
        ];
    }

    /** @return array{name: string, look: array<string, string|int|null>, picture_id: string|null, backdrop_id: string|null} */
    public function design(): array
    {
        $fields = $this->validated();

        return [
            'name' => $fields['name'],
            'look' => [...Look::DEFAULT, ...Arr::except($fields, ['name', ...self::PICTURES])],
            'picture_id' => $fields['center'] === 'picture' ? $fields['picture_id'] : null,
            'backdrop_id' => $fields['backdrop_id'] ?? null,
        ];
    }

    /**
     * New files of the person, the photo of the pet, and what the design already shows.
     *
     * @return list<mixed>
     */
    private function pictureRules(): array
    {
        $pet = Pet::query()->whereKey($this->route('id'))->first(['id', 'photo_id']);
        $design = $this->route('design') === null ? null : QrDesign::query()->where('pet_id', $pet?->id)->whereKey($this->route('design'))->first(self::PICTURES);

        return MediaRules::one(MediaCollection::Design, $this->user()->getKey(), $pet?->photo_id, $design?->picture_id, $design?->backdrop_id);
    }

    /** A pretty code that no camera can read is worse than none. */
    private function scannable(): Closure
    {
        return function (string $attribute, string $ink, Closure $fail): void {
            $veil = $this->filled('backdrop_id') ? min(100, max(0, $this->integer('veil', Look::DEFAULT['veil']))) : 100;
            foreach (['paper', 'paper_2'] as $name) {
                $paper = (string) $this->input($name);
                if (preg_match(self::HEX, $paper) === 1 && ! Look::canBeScanned($ink, $paper, $veil)) {
                    $fail(__('tags::errors.low_contrast'));

                    return;
                }
            }
        };
    }
}
