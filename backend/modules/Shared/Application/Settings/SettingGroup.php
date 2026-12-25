<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Settings;

use Closure;
use Modules\Shared\Application\Reference\Field;

/** Values of one module that the team may change without a release. Each field carries its own default. */
final class SettingGroup
{
    /** @var list<Field>|null */
    private ?array $built = null;

    /**
     * @param  Closure(): list<Field>  $fields
     * @param  bool  $shared  whether the site and the apps receive the values too
     */
    public function __construct(
        public readonly string $key,
        public readonly string $icon,
        private readonly Closure $fields,
        public readonly bool $shared = false,
    ) {}

    /** @return list<Field> */
    public function fields(): array
    {
        return $this->built ??= ($this->fields)();
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        $defaults = [];

        foreach ($this->fields() as $field) {
            $defaults[$field->name] = $field->initial();
        }

        return $defaults;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge(...array_map(fn (Field $field): array => $field->rules(), $this->fields()));
    }
}
