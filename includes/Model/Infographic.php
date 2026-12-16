<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic\Model;

defined('ABSPATH') || exit;

/**
 * A block's content after the Sanitizer has checked it: everything the Renderer needs, nothing it must re-check.
 */
final readonly class Infographic
{
    /**
     * @param  string  $heading  The block heading, or "".
     * @param  int  $heading_level  2 to 5.
     * @param  bool  $hide_heading  Whether the heading is visually hidden (it still labels the section).
     * @param  string  $intro  Inline HTML already cleaned by InlineHtml, or "".
     * @param  list<Tile>  $tiles  0 to 8 tiles.
     * @param  list<Chart>  $charts  0 to 3 charts.
     * @param  ?More  $more  The link under the numbers, or null.
     * @param  string  $background  One of Module::backgrounds()' keys.
     * @param  string  $width  One of Module::widths()' keys.
     */
    public function __construct(
        public string $heading,
        public int $heading_level,
        public bool $hide_heading,
        public string $intro,
        public array $tiles,
        public array $charts,
        public Source $source,
        public ?More $more,
        public string $background,
        public string $width,
    ) {}
}
