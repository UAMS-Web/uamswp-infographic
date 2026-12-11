<?php

/**
 * UAMSWeb\Infographic\Model\Chart: the units and orders a chart may have.
 *
 * @see includes/Model/Chart.php
 */

declare(strict_types=1);

use UAMSWeb\Infographic\Model\Chart;

it('lists every unit a chart may have', function (): void {
    expect(Chart::units())->toBe(['number', 'percent', 'dollars']);
});

it('lists every order a chart may sort its rows in', function (): void {
    expect(Chart::sorts())->toBe(['entered', 'descending']);
});
