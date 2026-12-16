<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic;

use UAMSWeb\Infographic\Model\Chart;

defined('ABSPATH') || exit;

/**
 * A chart value as AP style writes it. Pure: no WordPress calls.
 *
 * Numbers take a thousands comma from 1,000 up, at most two decimal places
 * and no trailing zeros ("12.5", not "12.50"). Percentages carry `%` with no
 * space ("56.2%"). Dollar amounts carry a leading `$`, with cents always as two
 * places ("$12.50") and none on a whole amount ("$2,700,000"). Wording such as
 * "$2.7 million" is the editor's to type in a row's display text.
 */
final class NumberFormat
{
    /**
     * Format a value for its chart's unit.
     */
    public static function format(float $value, string $unit): string
    {
        return match ($unit) {
            Chart::UNIT_PERCENT => self::number($value).'%',
            Chart::UNIT_DOLLARS => '$'.self::amount($value),
            default => self::number($value),
        };
    }

    /**
     * The value with a thousands comma and up to two decimal places, trailing zeros removed.
     */
    private static function number(float $value): string
    {
        $text = number_format($value, 2, '.', ',');

        return rtrim(rtrim($text, '0'), '.');
    }

    /**
     * The value with a thousands comma and its cents as two decimal places, or none when it is a whole amount.
     */
    private static function amount(float $value): string
    {
        return str_replace('.00', '', number_format($value, 2, '.', ','));
    }
}
