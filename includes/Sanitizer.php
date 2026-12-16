<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic;

use UAMSWeb\Infographic\Model\Chart;
use UAMSWeb\Infographic\Model\Infographic;
use UAMSWeb\Infographic\Model\More;
use UAMSWeb\Infographic\Model\Row;
use UAMSWeb\Infographic\Model\Source;
use UAMSWeb\Infographic\Model\Tile;
use UAMSWeb\Infographic\Model\Warning;

defined('ABSPATH') || exit;

/**
 * Block attributes to an Infographic, plus a warning for everything dropped or missing. Pure: no WordPress calls.
 *
 * Attributes arrive from post content, so any of them can be missing, of the
 * wrong type or hostile. Items are checked first and the limits applied to
 * what is left, so an invalid tile does not use up one of the eight places.
 * Each dropped item adds one warning; nothing dropped reaches the model.
 */
final class Sanitizer
{
    /** The most tiles a block shows. */
    // A constant is evaluated at compile time, before coverage starts; BlockTest asserts its value.
    // @pest-mutate-ignore: IncrementInteger,DecrementInteger
    public const MAX_TILES = 8;

    /** The fewest tiles a block should have, when it has any. */
    // A constant is evaluated at compile time, before coverage starts; BlockTest asserts its value.
    // @pest-mutate-ignore: IncrementInteger,DecrementInteger
    public const MIN_TILES = 2;

    /** The most charts a block shows. */
    // A constant is evaluated at compile time, before coverage starts; BlockTest asserts its value.
    // @pest-mutate-ignore: IncrementInteger,DecrementInteger
    public const MAX_CHARTS = 3;

    /** The most rows a chart shows. */
    // A constant is evaluated at compile time, before coverage starts; BlockTest asserts its value.
    // @pest-mutate-ignore: IncrementInteger,DecrementInteger
    public const MAX_ROWS = 12;

    /** The fewest rows a chart needs to be shown. */
    // A constant is evaluated at compile time, before coverage starts; BlockTest asserts its value.
    // @pest-mutate-ignore: IncrementInteger,DecrementInteger
    public const MIN_ROWS = 2;

    /**
     * Check a block's attributes.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{infographic: Infographic, warnings: list<Warning>}
     */
    public static function sanitize(array $attributes): array
    {
        $warnings = [];

        $heading = self::text($attributes['heading'] ?? null);
        $tiles = self::tiles($attributes['tiles'] ?? null, $warnings);
        $charts = self::charts($attributes['charts'] ?? null, $warnings);
        $source = self::source($attributes, [...$tiles, ...$charts], $warnings);
        $more = self::more($attributes, $warnings);

        if ($heading === '') {
            $warnings[] = new Warning(Warning::HEADING_MISSING);
        }

        if ($tiles === [] && $charts === []) {
            $warnings[] = new Warning(Warning::EMPTY);
        }

        $infographic = new Infographic(
            heading: $heading,
            heading_level: self::level($attributes['headingLevel'] ?? null),
            hide_heading: ($attributes['hideHeading'] ?? false) === true,
            intro: InlineHtml::clean(self::raw($attributes['intro'] ?? null)),
            tiles: $tiles,
            charts: $charts,
            source: $source,
            more: $more,
            background: Module::background($attributes['backgroundColor'] ?? null),
            width: Module::width($attributes['contentWidth'] ?? null),
        );

        return ['infographic' => $infographic, 'warnings' => $warnings];
    }

    /**
     * The tiles worth showing, at most MAX_TILES of them.
     *
     * A single tile is kept, with a warning: the editor holds the save until
     * there are two, and a page saved another way still shows its number.
     *
     * @param  list<Warning>  $warnings
     * @return list<Tile>
     */
    private static function tiles(mixed $value, array &$warnings): array
    {
        $tiles = [];

        foreach (self::items($value) as $position => $item) {
            $label = self::text($item['label'] ?? null);
            $number = self::text($item['value'] ?? null);

            if ($label === '') {
                $warnings[] = new Warning(Warning::TILE_NO_LABEL, [$position]);

                continue;
            }

            if ($number === '') {
                $warnings[] = new Warning(Warning::TILE_NO_VALUE, [$position]);

                continue;
            }

            $tiles[] = new Tile($number, $label, InlineHtml::clean(self::raw($item['detail'] ?? null)), self::item_source($item, $label, $warnings));
        }

        if ($tiles !== [] && count($tiles) < self::MIN_TILES) {
            $warnings[] = new Warning(Warning::ONE_TILE, [self::MIN_TILES]);
        }

        foreach (array_slice($tiles, self::MAX_TILES) as $dropped) {
            $warnings[] = new Warning(Warning::TOO_MANY_TILES, [$dropped->label, self::MAX_TILES]);
        }

        return array_slice($tiles, 0, self::MAX_TILES);
    }

    /**
     * The charts worth showing, at most MAX_CHARTS of them.
     *
     * @param  list<Warning>  $warnings
     * @return list<Chart>
     */
    private static function charts(mixed $value, array &$warnings): array
    {
        $charts = [];

        foreach (self::items($value) as $position => $item) {
            $title = self::text($item['title'] ?? null);

            if ($title === '') {
                $warnings[] = new Warning(Warning::CHART_NO_TITLE, [$position]);

                continue;
            }

            $rows = self::rows($item['rows'] ?? null, $title, $warnings);

            if (count($rows) < self::MIN_ROWS) {
                $warnings[] = new Warning(Warning::CHART_TOO_FEW_ROWS, [$title, self::MIN_ROWS]);

                continue;
            }

            $unit = self::text($item['unit'] ?? null);
            $sort = self::text($item['sort'] ?? null);
            $label_heading = self::text($item['labelHeading'] ?? null);
            $value_heading = self::text($item['valueHeading'] ?? null);

            $charts[] = new Chart(
                title: $title,
                unit: in_array($unit, Chart::units(), true) ? $unit : Chart::UNIT_NUMBER,
                sort: in_array($sort, Chart::sorts(), true) ? $sort : Chart::SORT_ENTERED,
                label_heading: $label_heading,
                value_heading: $value_heading,
                rows: $rows,
                source: self::item_source($item, $title, $warnings),
            );
        }

        foreach (array_slice($charts, self::MAX_CHARTS) as $dropped) {
            $warnings[] = new Warning(Warning::TOO_MANY_CHARTS, [$dropped->title, self::MAX_CHARTS]);
        }

        return array_slice($charts, 0, self::MAX_CHARTS);
    }

    /**
     * A chart's rows worth showing, at most MAX_ROWS of them.
     *
     * @param  list<Warning>  $warnings
     * @return list<Row>
     */
    private static function rows(mixed $value, string $title, array &$warnings): array
    {
        $rows = [];

        foreach (self::items($value) as $position => $item) {
            $label = self::text($item['label'] ?? null);
            $number = self::number($item['value'] ?? null);

            if ($label === '') {
                $warnings[] = new Warning(Warning::ROW_NO_LABEL, [$title, $position]);

                continue;
            }

            if ($number === null) {
                $warnings[] = new Warning(Warning::ROW_BAD_VALUE, [$title, $label]);

                continue;
            }

            $rows[] = new Row($label, $number, self::text($item['display'] ?? null));
        }

        foreach (array_slice($rows, self::MAX_ROWS) as $dropped) {
            $warnings[] = new Warning(Warning::TOO_MANY_ROWS, [$title, $dropped->label, self::MAX_ROWS]);
        }

        return array_slice($rows, 0, self::MAX_ROWS);
    }

    /**
     * A tile's or chart's own source and date, or null when it uses the block's.
     *
     * A date that does not parse still counts as the item's own, so the item
     * shows no date and never the block's, which the editor meant to replace.
     *
     * @param  array<mixed>  $item
     * @param  string  $name  The tile's label or the chart's title, for the warnings.
     * @param  list<Warning>  $warnings
     */
    private static function item_source(array $item, string $name, array &$warnings): ?Source
    {
        $text = self::text($item['sourceText'] ?? null);
        $url = self::text($item['sourceUrl'] ?? null);
        $raw_date = self::text($item['asOf'] ?? null);
        $date = ApDate::normalize($raw_date) ?? '';

        if ($text === '' && $url !== '') {
            $warnings[] = new Warning(Warning::ITEM_LINK_ALONE, [$name]);
            $url = '';
        } elseif ($url !== '' && ! self::is_web_url($url)) {
            $warnings[] = new Warning(Warning::ITEM_URL_INVALID, [$name]);
            $url = '';
        }

        if ($raw_date !== '' && $date === '') {
            $warnings[] = new Warning(Warning::ITEM_DATE_INVALID, [$name]);
        } elseif ($raw_date === '' && $text !== '') {
            $warnings[] = new Warning(Warning::ITEM_DATE_MISSING, [$name]);
        }

        return $text === '' && $raw_date === '' ? null : new Source($text, $url, $date);
    }

    /**
     * The block's source line. A link that is not http or https, and a date that does not parse, are dropped.
     *
     * Each part is asked for only while something uses it: an item with its own
     * source uses neither, an item with only its own date uses the name, and a
     * block with nothing to show yet uses both.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<Tile|Chart>  $items  Everything the block shows.
     * @param  list<Warning>  $warnings
     */
    private static function source(array $attributes, array $items, array &$warnings): Source
    {
        $text = self::text($attributes['sourceText'] ?? null);
        $url = self::text($attributes['sourceUrl'] ?? null);
        $raw_date = self::text($attributes['asOf'] ?? null);
        $date = ApDate::normalize($raw_date) ?? '';
        $date_used = $items === [];
        $name_used = $items === [];

        foreach ($items as $item) {
            $date_used = $date_used || ! $item->source instanceof Source;
            $name_used = $name_used || ! $item->source instanceof Source || $item->source->text === '';
        }

        if ($url !== '' && ! self::is_web_url($url)) {
            $warnings[] = new Warning(Warning::URL_INVALID);
            $url = '';
        }

        if ($text === '' && $name_used) {
            $warnings[] = new Warning(Warning::SOURCE_MISSING);
        }

        if ($raw_date !== '' && $date === '') {
            $warnings[] = new Warning(Warning::DATE_INVALID);
        } elseif ($raw_date === '' && $date_used) {
            $warnings[] = new Warning(Warning::DATE_MISSING);
        }

        return new Source($text, $url, $date);
    }

    /**
     * The link under the numbers, or null when none is wanted or it lacks its button text or a usable address.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<Warning>  $warnings
     */
    private static function more(array $attributes, array &$warnings): ?More
    {
        $text = self::text($attributes['moreText'] ?? null);
        $label = self::text($attributes['moreButtonText'] ?? null);
        $url = self::text($attributes['moreButtonUrl'] ?? null);
        $description = self::text($attributes['moreButtonDescription'] ?? null);

        if ([$text, $label, $url, $description] === ['', '', '', '']) {
            return null;
        }

        if ($label === '' || $url === '') {
            $warnings[] = new Warning(Warning::MORE_INCOMPLETE);

            return null;
        }

        if (! self::is_web_url($url)) {
            $warnings[] = new Warning(Warning::MORE_URL_INVALID);

            return null;
        }

        return new More($text, $label, $url, $description);
    }

    /**
     * A heading level from 2 to 5, else 2.
     */
    private static function level(mixed $value): int
    {
        $level = match (true) {
            is_int($value) => $value,
            is_string($value) && ctype_digit($value) => (int) $value,
            default => null,
        };

        // 2 is both the lowest level allowed and the fallback.
        return in_array($level, [3, 4, 5], true) ? $level : 2;
    }

    /**
     * The array items of a list attribute, keyed by their 1-based position among all its entries.
     *
     * @return array<int, array<mixed>>
     */
    private static function items(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];
        $position = 0;

        foreach ($value as $item) {
            $position++;

            if (is_array($item)) {
                $items[$position] = $item;
            }
        }

        return $items;
    }

    /**
     * A plain-text attribute: a string or number, with tags removed and whitespace collapsed, else ''.
     */
    private static function text(mixed $value): string
    {
        $raw = self::raw($value);

        // preg_replace() returns null for text that is not valid UTF-8, which is then dropped.
        return trim(preg_replace('/\s+/u', ' ', strip_tags($raw)) ?? '');
    }

    /**
     * A string or number as a string, else ''.
     */
    private static function raw(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';
    }

    /**
     * A finite number of 0 or more, from a number or numeric text ("1,652" counts), else null.
     */
    private static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            // An int returned as ?float is widened to float, so this cast cannot be observed.
            // @pest-mutate-ignore: RemoveDoubleCast
            $number = (float) $value;
        } elseif (is_string($value) && is_numeric($clean = str_replace(',', '', $value))) {
            $number = (float) $clean;
        } else {
            return null;
        }

        return is_finite($number) && $number >= 0 ? $number : null;
    }

    /**
     * Whether a link is an absolute http or https URL with a host.
     */
    private static function is_web_url(string $url): bool
    {
        return preg_match('#^https?://#i', $url) === 1
            && is_string(parse_url($url, PHP_URL_HOST))
            && preg_match('/[\x00-\x20"<>]/', $url) !== 1;
    }
}
