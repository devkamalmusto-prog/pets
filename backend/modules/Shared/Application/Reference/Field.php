<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Reference;

use Closure;
use Illuminate\Validation\Rule;

/** One field of a managed list: its validation rules, and what the admin form needs to draw it. */
final class Field
{
    private bool $required = false;

    private ?string $options = null;

    /** @var list<string> */
    private array $choices = [];

    /** @var array{int|float, int|float}|null */
    private ?array $between = null;

    private mixed $default = null;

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
        $field = new self($name, 'number', ['integer', "between:{$min},{$max}"]);
        $field->between = [$min, $max];

        return $field;
    }

    /** Where a row stands among the others. Left empty, it comes with the first. */
    public static function position(string $name = 'sort'): self
    {
        return self::number($name, max: 999)->default(0);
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

    /**
     * Parts that can be hidden and put in order. The value holds the shown ones, first to last.
     *
     * @param  list<string>  $choices
     */
    public static function order(string $name, array $choices): self
    {
        $field = new self($name, 'order', []);
        $field->choices = $choices;

        return $field;
    }

    public static function color(string $name): self
    {
        return new self($name, 'color', ['string', 'regex:/^#[0-9a-f]{6}$/i']);
    }

    /** An address outside the platform. */
    public static function link(string $name): self
    {
        return new self($name, 'link', ['string', 'max:300', 'url:https,http']);
    }

    /** Where a button leads: a page of the site, or an address outside it. */
    public static function place(string $name): self
    {
        return new self($name, 'place', ['string', 'max:300', 'regex:#^(/(?![/\\\\])|https?://)\S*$#']);
    }

    /** A picture of the site itself, uploaded by the team. */
    public static function picture(string $name): self
    {
        return new self($name, 'picture', ['uuid', Rule::exists('media', 'id')->where('collection', 'site')->withoutTrashed()]);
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

    /** What a setting holds until someone changes it, and what a row gets when the input is left empty. */
    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    public function initial(): mixed
    {
        return $this->default;
    }

    /** Key of the list a drop-down is fed by. */
    public function list(): ?string
    {
        return $this->options;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // A switch is on or off. It is never left empty.
        $presence = match (true) {
            $this->required => 'required',
            $this->type === 'toggle' => 'sometimes',
            default => 'nullable',
        };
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
            'order' => [$this->name => ['present', 'array', $this->eachOnce(...)]],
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
            'between' => $this->between,
            'default' => $this->default,
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    private function eachOnce(string $attribute, mixed $value, Closure $fail): void
    {
        if (array_diff($value, $this->choices) !== [] || count($value) !== count(array_unique($value))) {
            $fail('validation.in')->translate();
        }
    }
}
