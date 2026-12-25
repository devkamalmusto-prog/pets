<?php

declare(strict_types=1);

namespace Modules\Tags\Domain;

/** Every choice that gives a code its look. The code itself, and the page it opens, never change. */
final class Look
{
    public const array SHAPES = ['card', 'round', 'bone', 'bracelet', 'heart', 'house', 'cat', 'paw', 'fish', 'shield', 'capsule'];

    public const array LINES = ['thin', 'thick', 'dashed', 'none'];

    public const array ORNAMENTS = ['paw', 'bone', 'heart', 'star', 'fish', 'none'];

    public const array DOTS = ['square', 'round', 'soft', 'bars', 'diamond', 'leaf', 'heart', 'star'];

    public const array CORNERS = ['square', 'soft', 'round', 'leaf'];

    public const array PUPILS = ['square', 'soft', 'round', 'diamond', 'heart', 'star'];

    public const array CENTERS = ['none', 'paw', 'species', 'photo', 'picture', 'brand'];

    public const array SIZES = ['small', 'medium', 'large'];

    public const array EDGES = ['round', 'soft'];

    /** How more than one colour is spread over the dots. */
    public const array BLENDS = ['down', 'across', 'slant', 'ring', 'confetti'];

    /** How much of the ground stays behind the code when a picture fills the tag, of a hundred. */
    public const array VEILS = [100, 90, 80, 70];

    /** Colours that a camera has to tell from the ground. */
    public const array DARK = ['ink', 'ink_2', 'ink_3', 'ink_4', 'eye', 'pupil'];

    /** What a card shows until its owner designs one. */
    public const array DEFAULT = [
        'shape' => 'card', 'line' => 'thin', 'ornament' => 'paw', 'dots' => 'soft', 'corners' => 'soft', 'pupils' => 'soft',
        'ink' => '#3e0a69', 'ink_2' => null, 'ink_3' => null, 'ink_4' => null, 'blend' => 'slant', 'eye' => null, 'pupil' => null,
        'paper' => '#ffffff', 'paper_2' => null, 'accent' => '#4fc3a1', 'accent_2' => null, 'lettering' => null,
        'center' => 'paw', 'center_size' => 'medium', 'center_edge' => 'round', 'veil' => 90, 'caption' => null, 'note' => null,
    ];

    /** Colours that a camera reads easily and that look good on a collar: dots, ground, frame, and a second colour of the dots. */
    public const array COLORS = [
        ['#3e0a69', '#ffffff', '#4dc09c', null],
        ['#0b5f47', '#f2fbf7', '#7c3aed', null],
        ['#a3173c', '#fff7f9', '#f0a23c', null],
        ['#123c69', '#f4f9ff', '#f0a23c', null],
        ['#7d4300', '#fff8ec', '#c4204a', null],
        ['#1b1b1f', '#ffffff', '#4dc09c', null],
        ['#5b1a99', '#fff9fe', '#f0a23c', '#c2185b'],
        ['#0b5f7a', '#f3fcff', '#4dc09c', '#5b21b6'],
        ['#9a3412', '#fffaf3', '#f5b83d', '#be123c'],
        ['#14532d', '#f8fff4', '#f0a23c', '#0e6a85'],
    ];

    /** Phone cameras need dark dots on a light ground, this many times darker. */
    private const float MIN_CONTRAST = 4.5;

    /** @param int $veil how much of the ground covers a picture behind the code. The darkest picture is assumed. */
    public static function canBeScanned(string $ink, string $paper, int $veil = 100): bool
    {
        return (self::luminance($paper, $veil) + 0.05) / (self::luminance($ink) + 0.05) >= self::MIN_CONTRAST;
    }

    private static function luminance(string $hex, int $veil = 100): float
    {
        $channels = array_map(static function (string $pair) use ($veil): float {
            $value = hexdec($pair) * $veil / 100 / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
