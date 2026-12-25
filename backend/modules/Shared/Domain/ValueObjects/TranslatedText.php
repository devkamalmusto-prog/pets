<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\ValueObjects;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use JsonSerializable;
use Modules\Shared\Domain\Casts\AsTranslatedText;
use Stringable;

/** Text stored once per language in one JSONB column, so a new language needs no migration. */
final readonly class TranslatedText implements Castable, JsonSerializable, Stringable
{
    /** @param array<string, string> $values */
    public function __construct(public array $values) {}

    public function __toString(): string
    {
        return $this->in(app()->getLocale());
    }

    public function in(string $locale): string
    {
        return $this->values[$locale] ?? $this->values[config('app.fallback_locale')] ?? (string) array_first($this->values);
    }

    public function jsonSerialize(): string
    {
        return (string) $this;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return CastsAttributes<self, self|array<string, string>>
     */
    public static function castUsing(array $arguments): CastsAttributes
    {
        return new AsTranslatedText;
    }
}
