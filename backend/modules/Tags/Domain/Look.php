<?php

declare(strict_types=1);

namespace Modules\Tags\Domain;

/** Every choice that gives a code its look. The code itself, and the page it opens, never change. */
final class Look
{
    public const array SHAPES = ['card', 'round', 'bone', 'bracelet', 'heart', 'house'];

    public const array DOTS = ['square', 'round', 'soft', 'diamond'];

    public const array CORNERS = ['square', 'soft', 'round'];

    public const array CENTERS = ['none', 'paw', 'species', 'photo', 'brand'];

    /** What a card shows until its owner designs one. */
    public const array DEFAULT = [
        'shape' => 'card', 'dots' => 'soft', 'corners' => 'soft', 'center' => 'paw',
        'ink' => '#3e0a69', 'paper' => '#ffffff', 'accent' => '#4fc3a1', 'caption' => null,
    ];

    /** Pairs that a camera reads easily and that look good on a collar: dots, ground, frame. */
    public const array COLORS = [
        ['#3e0a69', '#ffffff', '#4dc09c'],
        ['#0b5f47', '#f2fbf7', '#7c3aed'],
        ['#a3173c', '#fff7f9', '#f0a23c'],
        ['#123c69', '#f4f9ff', '#f0a23c'],
        ['#7d4300', '#fff8ec', '#c4204a'],
        ['#1b1b1f', '#ffffff', '#4dc09c'],
    ];

    /** Phone cameras need dark dots on a light ground, this many times darker. */
    private const float MIN_CONTRAST = 4.5;

    public static function canBeScanned(string $ink, string $paper): bool
    {
        [$dark, $light] = [self::luminance($ink), self::luminance($paper)];

        return ($light + 0.05) / ($dark + 0.05) >= self::MIN_CONTRAST;
    }

    private static function luminance(string $hex): float
    {
        $channels = array_map(static function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
