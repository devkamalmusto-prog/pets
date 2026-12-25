<?php

declare(strict_types=1);

namespace Modules\Media\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Media\Domain\MediaCollection;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Http\ApiRequest;

final class UploadRequest extends ApiRequest
{
    public function rules(): array
    {
        $allowed = $this->user()
            ? MediaCollection::cases()
            : array_filter(MediaCollection::cases(), fn (MediaCollection $case): bool => $case->openToGuests());
        $edge = (int) config('media.max_edge');
        $mimes = MediaCollection::tryFrom((string) $this->input('collection'))?->mimes() ?? [];

        return [
            'collection' => ['required', Rule::enum(MediaCollection::class)->only(array_values($allowed))],
            'file' => array_filter([
                'required', 'file', 'max:'.app(Settings::class)->int('files.max_mb') * 1024, 'mimetypes:'.implode(',', $mimes),
                $this->file('file')?->getMimeType() === 'application/pdf' ? null : "dimensions:min_width=80,min_height=80,max_width={$edge},max_height={$edge}",
            ]),
        ];
    }

    public function collection(): MediaCollection
    {
        return MediaCollection::from($this->validated('collection'));
    }
}
