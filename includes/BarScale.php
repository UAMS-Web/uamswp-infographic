<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic;

use UAMSWeb\Infographic\Model\Chart;

defined('ABSPATH') || exit;

/**
 * Bar widths as percentages of the space a bar may fill. Pure: no WordPress calls.
 *
 * Bars always start at zero. A percent chart scales to 100, so a 56.2% row is
 * 56.2% wide and a value over 100 is drawn full width. Any other chart scales
 * to its largest value, which is drawn full width. Widths are rounded to two
 * decimal places.
 */
final class BarScale
{
    /**
     * The width of each value's bar, in the order given.
     *
     * @param  list<float>  $values  Values of 0 or more.
     * @return list<float>
     */
    public static function widths(array $values, string $unit): array
    {
        if ($values === []) {
            return [];
        }

        $scale = $unit === Chart::UNIT_PERCENT ? 100.0 : max($values);

        return array_map(
            static fn (float $value): float => $scale > 0 ? round(min($value, $scale) / $scale * 100, 2) : 0.0,
            $values
        );
    }
}
