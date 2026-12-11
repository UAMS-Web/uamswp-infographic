<?php

/**
 * UAMSWeb\Infographic\BarScale: gate cases 1 to 3.
 *
 * @see includes/BarScale.php
 */

declare(strict_types=1);

use UAMSWeb\Infographic\BarScale;

it('scales a number chart to its largest value', function (array $values, array $widths): void {
    expect(BarScale::widths($values, 'number'))->toBe($widths);
})->with([
    'three rows' => [[19.0, 17.0, 15.0], [100.0, 89.47, 78.95]],
    'two rows' => [[3.0, 1.0], [100.0, 33.33]],
    'largest last' => [[1.0, 4.0], [25.0, 100.0]],
]);

it('scales a dollars chart the same way', function (): void {
    expect(BarScale::widths([450000.0, 2700000.0], 'dollars'))->toBe([16.67, 100.0]);
});

it('scales a percent chart to 100, not to its largest value', function (): void {
    expect(BarScale::widths([56.2, 40.0], 'percent'))->toBe([56.2, 40.0]);
});

it('draws a percent over 100 full width', function (): void {
    expect(BarScale::widths([150.0, 50.0], 'percent'))->toBe([100.0, 50.0]);
});

it('returns zero widths for all-zero values without dividing by zero', function (): void {
    expect(BarScale::widths([0.0, 0.0], 'number'))->toBe([0.0, 0.0])
        ->and(BarScale::widths([5.0, 0.0], 'number'))->toBe([100.0, 0.0])
        ->and(BarScale::widths([], 'number'))->toBe([]);
});
