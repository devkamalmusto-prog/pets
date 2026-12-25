<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\ValueObjects;

/** Phone numbers are stored in E.164, whatever way they were typed. */
final class Phone
{
    public const string PATTERN = '/^\+[1-9]\d{7,14}$/';

    public static function normalize(string $typed): ?string
    {
        $digits = (string) preg_replace('/[^\d+]/', '', strtr($typed, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            range('0', '9'),
        )));

        return match (true) {
            $digits === '' => null,
            str_starts_with($digits, '00') => '+'.substr($digits, 2),
            str_starts_with($digits, '0') => '+'.config('pety.phone_code').substr($digits, 1),
            default => $digits,
        };
    }
}
