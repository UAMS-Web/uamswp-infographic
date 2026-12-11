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
 * space ("56.2%"), and dollar amounts a leading `$` ("$2,700,000"). Wording
 * such as "$2.7 million" is the editor's to type in a row's display text.
 */
final class NumberFormat
{
    /**
     * Format a value for its chart's unit.
     */
    public static function format(float $value, string $unit): string
    {
        $number = self::number($value);

        return match ($unit) {
            Chart::UNIT_PERCENT => $number.'%',
            Chart::UNIT_DOLLARS => '$'.$number,
            default => $number,
        };
    }

    /**
     * The value with a thousands comma and up to two decimal places, trailing zeros removed.
     */
    private static function number(float $value): string
    {
        $text = number_format(round($value, 2), 2, '.', ',');

        return rtrim(rtrim($text, '0'), '.');
    }
}
