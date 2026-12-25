<?php

declare(strict_types=1);

namespace Modules\Shared\Http\Requests;

use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Http\ApiRequest;

final class SaveReferenceRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can($this->list()->ability());
    }

    public function rules(): array
    {
        return $this->list()->rules($this->route('id'));
    }

    /** An input left empty means what the list starts it with. */
    public function fields(): array
    {
        $values = parent::fields();

        foreach ($this->list()->fields() as $field) {
            if (array_key_exists($field->name, $values)) {
                $values[$field->name] ??= $field->initial();
            }
        }

        return $values;
    }

    public function list(): ReferenceList
    {
        return app(ReferenceRegistry::class)->get((string) $this->route('list'));
    }
}
