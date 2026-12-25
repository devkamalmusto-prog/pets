<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/** @implements CastsAttributes<TranslatedText, TranslatedText|array<string, string>> */
final class AsTranslatedText implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?TranslatedText
    {
        return is_string($value) ? new TranslatedText(json_decode($value, true, flags: JSON_THROW_ON_ERROR)) : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : json_encode(
            $value instanceof TranslatedText ? $value->values : $value,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        );
    }
}
