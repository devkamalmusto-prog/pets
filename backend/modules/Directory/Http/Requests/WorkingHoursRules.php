<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

/** A week of opening hours. A day without hours is a day off. */
final class WorkingHoursRules
{
    private const array DAYS = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'];

    /** @return array<string, list<string>> */
    public static function for(string $field): array
    {
        $rules = [$field => ['nullable', 'array:'.implode(',', self::DAYS)]];
        foreach (self::DAYS as $day) {
            $rules["{$field}.{$day}"] = ['nullable', 'array:open,close'];
            $rules["{$field}.{$day}.open"] = ["required_with:{$field}.{$day}", 'date_format:H:i'];
            $rules["{$field}.{$day}.close"] = ["required_with:{$field}.{$day}", 'date_format:H:i'];
        }

        return $rules;
    }
}
