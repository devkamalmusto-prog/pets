<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

/** Makes Arabic spellings comparable: hamza forms, alef maqsura, taa marbuta, diacritics and digits. */
final class TextNormalizer
{
    private const array SAME = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و', 'ة' => 'ه', 'ـ' => '',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    public static function normalize(string $text): string
    {
        $plain = (string) preg_replace('/[\x{064B}-\x{0652}\x{0670}]/u', '', mb_strtolower($text));

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', strtr($plain, self::SAME)));
    }
}
