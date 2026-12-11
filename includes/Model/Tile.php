<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic\Model;

defined('ABSPATH') || exit;

/**
 * One statistic tile: a value shown as typed, its label and an optional detail line.
 */
final readonly class Tile
{
    /**
     * @param  string  $value  The value as the editor typed it ("1,652", "#1", "1 in 5").
     * @param  string  $label  What the value counts; never empty.
     * @param  string  $detail  Inline HTML (links, strong, em) already cleaned by InlineHtml, or "".
     */
    public function __construct(
        public string $value,
        public string $label,
        public string $detail,
    ) {}
}
