<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Requests;

use Modules\Shared\Http\ApiRequest;

/** The mate is chosen by the code on its card, or from the person's own pets. The day may be past, planned or unknown. */
final class MatingRequest extends ApiRequest
{
    public function rules(): array
    {
        $new = $this->isMethod('post');

        return [
            'mate_code' => [$new ? 'nullable' : 'exclude', 'required_without:mate_id', 'string', 'size:8', 'alpha_num:ascii'],
            'mate_id' => [$new ? 'nullable' : 'exclude', 'uuid'],
            'met_on' => ['nullable', 'date_format:Y-m-d', 'after:'.today()->subYears(40)->toDateString(), 'before:'.today()->addYears(2)->toDateString()],
            'note' => ['nullable', 'string', 'max:300'],
            'accept_kinship' => ['sometimes', 'boolean'],
        ];
    }
}
