<?php

declare(strict_types=1);

namespace Modules\Control\Http\Requests;

use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Http\ApiRequest;

final class SaveSettingsRequest extends ApiRequest
{
    public function rules(): array
    {
        return $this->group()->rules();
    }

    /** Numbers of a form arrive as text; a setting keeps its own type. */
    public function fields(): array
    {
        $fields = $this->validated();

        foreach ($this->group()->fields() as $field) {
            $fields[$field->name] = $this->typed($field, $fields[$field->name] ?? null);
        }

        return $fields;
    }

    private function typed(Field $field, mixed $value): mixed
    {
        return match (true) {
            $field->type === 'toggle' => (bool) $value,
            $value === null, $value === '' => null,
            $field->type === 'number' => (int) $value,
            $field->type === 'color' => strtolower((string) $value),
            $field->type === 'pin' => array_map(floatval(...), $value),
            in_array($field->type, ['translated', 'translated_long'], true) => array_filter($value, fn (?string $text): bool => $text !== null && $text !== '') ?: null,
            default => $value,
        };
    }

    private function group(): SettingGroup
    {
        return app(SettingRegistry::class)->get((string) $this->route('group'));
    }
}
