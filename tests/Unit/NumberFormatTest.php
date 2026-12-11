<?php

/**
 * UAMSWeb\Infographic\NumberFormat: gate case 4.
 *
 * @see includes/NumberFormat.php
 */

declare(strict_types=1);

use UAMSWeb\Infographic\NumberFormat;

it('formats a value in AP style for its unit', function (float $value, string $unit, string $expected): void {
    expect(NumberFormat::format($value, $unit))->toBe($expected);
})->with([
    'thousands comma' => [1652.0, 'number', '1,652'],
    'no comma below 1,000' => [999.0, 'number', '999'],
    'comma at 1,000' => [1000.0, 'number', '1,000'],
    'millions' => [1234567.0, 'number', '1,234,567'],
    'no trailing zero' => [12.50, 'number', '12.5'],
    'two decimal places at most' => [3.14159, 'number', '3.14'],
    'zero' => [0.0, 'number', '0'],
    'small percent' => [0.6, 'percent', '0.6%'],
    'percent' => [56.2, 'percent', '56.2%'],
    'whole percent' => [40.0, 'percent', '40%'],
    'dollars' => [2700000.0, 'dollars', '$2,700,000'],
    'dollars and cents' => [12.5, 'dollars', '$12.5'],
    'unknown unit is a number' => [1652.0, 'furlongs', '1,652'],
]);
