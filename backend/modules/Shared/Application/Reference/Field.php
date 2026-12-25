<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Reference;

use Illuminate\Validation\Rule;

/** One field of a managed list: its validation rules, and what the admin form needs to draw it. */
final class Field
{
    private bool $required = false;

    private ?string $options = null;

    /** @var list<string> */
    private array $choices = [];

    /** @param list<mixed> $rules */
    private function __construct(
        public readonly string $name,
        public readonly string $type,
        private array $rules,
    ) {}

    public static function text(string $name, int $max = 120): self
    {
        return new self($name, 'text', ['string', "max:{$max}"]);
    }

    /** Text in every supported language. */
    public static function translated(string $name, int $max = 120): self
    {
        return new self($name, 'translated', ["max:{$max}"]);
    }

    public static function longText(string $name, int $max = 20000): self
    {
        return new self($name, 'translated_long', ["max:{$max}"]);
    }

    public static function number(string $name, int $min = 0, int $max = 100000): self
    {
        return new self($name, 'number', ['integer', "between:{$min},{$max}"]);
    }

    /** @param string ...$rules more rules, such as lt:price_usd */
    public static function money(string $name, string ...$rules): self
    {
        return new self($name, 'money', ['numeric', 'decimal:0,2', 'between:0,99999', ...array_values($rules)]);
    }

    public static function date(string $name): self
    {
        return new self($name, 'date', ['date_format:Y-m-d']);
    }

    public static function toggle(string $name): self
    {
        return new self($name, 'toggle', ['boolean']);
    }

    public static function icon(string $name = 'icon'): self
    {
        return new self($name, 'icon', ['string', 'max:40', 'regex:/^[a-z0-9-]+$/']);
    }

    public static function pin(string $name): self
    {
        return new self($name, 'pin', []);
    }

    /** @param list<string> $choices */
    public static function choice(string $name, array $choices): self
    {
        $field = new self($name, 'choice', [Rule::in($choices)]);
        $field->choices = $choices;

        return $field;
    }

    /** @param list<string> $choices */
    public static function choices(string $name, array $choices): self
    {
        $field = new self($name, 'choices', []);
        $field->choices = $choices;

        return $field;
    }

    /** A drop-down fed by another managed list. */
    public static function reference(string $name, string $list, string $table): self
    {
        $field = new self($name, 'reference', ['uuid', Rule::exists($table, 'id')->withoutTrashed()]);
        $field->options = $list;

        return $field;
    }

    public function required(): self
    {
        $this->required = true;

        return $this;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $presence = $this->required ? 'required' : 'nullable';
        /** @var list<string> $locales */
        $locales = config('app.supported_locales');

        return match ($this->type) {
            'translated', 'translated_long' => [
                $this->name => [$presence, 'array:'.implode(',', $locales)],
                ...array_fill_keys(
                    array_map(fn (string $locale): string => "{$this->name}.{$locale}", $locales),
                    [$presence, 'string', ...$this->rules],
                ),
            ],
            'choices' => [
                $this->name => [$presence, 'array'],
                $this->name.'.*' => [Rule::in($this->choices)],
            ],
            'pin' => [
                $this->name => [$presence, 'array:lat,lng'],
                $this->name.'.lat' => ["required_with:{$this->name}", 'numeric', 'between:-90,90'],
                $this->name.'.lng' => ["required_with:{$this->name}", 'numeric', 'between:-180,180'],
            ],
            default => [$this->name => [$presence, ...$this->rules]],
        };
    }

    /** @return array<string, mixed> */
    public function schema(): array
    {
        return array_filter([
            'name' => $this->name,
            'type' => $this->type,
            'required' => $this->required,
            'options' => $this->options,
            'choices' => $this->choices,
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }
}
