<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic;

use UAMSWeb\Infographic\Model\Chart;
use UAMSWeb\Infographic\Model\Infographic;
use UAMSWeb\Infographic\Model\More;
use UAMSWeb\Infographic\Model\Row;
use UAMSWeb\Infographic\Model\Tile;
use UAMSWeb\Infographic\Model\Warning;

defined('ABSPATH') || exit;

/**
 * An Infographic to HTML, through templates/infographic.php.
 *
 * Every value the template prints is worked out here: the formatted numbers,
 * the bar widths, the row order, the AP-style date and the element ids. The
 * template only escapes and prints.
 */
final class Renderer
{
    /**
     * The attributes of the block's outer `section`, for `get_block_wrapper_attributes()`.
     *
     * The `uams-module alignfull bg-*` classes are the UAMS 2020 theme's, so the
     * block takes the theme's padding and the Auto background alternates
     * with the theme's blocks. A block with no heading is not labeled, and
     * the editor preview says so.
     *
     * @return array<string, string>
     */
    public static function wrapper(Infographic $infographic, string $id): array
    {
        $wrapper = [
            'class' => implode(' ', ['uamswp-ig', 'uams-module', 'alignfull', $infographic->background, 'uamswp-ig--'.$infographic->width]),
        ];

        if ($infographic->heading !== '') {
            $wrapper['aria-labelledby'] = $id.'-h';
        }

        return $wrapper;
    }

    /**
     * Render the block.
     *
     * @param  list<Warning>  $warnings
     * @param  string  $id  A unique prefix for the block's element ids.
     * @param  string  $wrapper_attributes  The outer `section`'s attributes, already escaped.
     * @param  bool  $show_warnings  True only in the editor preview.
     */
    public static function render(Infographic $infographic, array $warnings, string $id, string $wrapper_attributes, bool $show_warnings): string
    {
        $view = self::view($infographic, $warnings, $id, $wrapper_attributes, $show_warnings);

        ob_start();
        require __DIR__.'/../templates/infographic.php';

        // ob_get_clean() is false only with no buffer open, and one is opened above.
        // @pest-mutate-ignore: RemoveStringCast
        return (string) ob_get_clean();
    }

    /**
     * Everything the template prints.
     *
     * @param  list<Warning>  $warnings
     * @return array<string, mixed>
     */
    public static function view(Infographic $infographic, array $warnings, string $id, string $wrapper_attributes, bool $show_warnings): array
    {
        $charts = [];

        foreach ($infographic->charts as $index => $chart) {
            $charts[] = self::chart($chart, $id.'-c'.($index + 1));
        }

        $source = $infographic->source;
        $more = $infographic->more;

        return [
            'wrapper_attributes' => $wrapper_attributes,
            'heading' => $infographic->heading,
            'heading_id' => $id.'-h',
            'heading_tag' => 'h'.$infographic->heading_level,
            'hide_heading' => $infographic->hide_heading,
            'intro' => $infographic->intro,
            'tiles' => array_map(
                static fn (Tile $tile): array => ['value' => $tile->value, 'label' => $tile->label, 'detail' => $tile->detail],
                $infographic->tiles
            ),
            'tile_columns' => self::tile_columns(count($infographic->tiles)),
            'charts' => $charts,
            'source' => [
                'text' => $source->text,
                'url' => $source->url,
                'date' => ApDate::format($source->as_of) ?? '',
            ],
            'more' => $more instanceof More ? [
                'text' => $more->text,
                'label' => $more->label,
                'url' => $more->url,
                'description' => $more->description,
            ] : null,
            'allowed_html' => InlineHtml::allowed(),
            'warnings' => $show_warnings ? array_map([self::class, 'message'], $warnings) : [],
        ];
    }

    /**
     * How many tiles the first row holds in a wide block: up to four stay on one row, more split over two, the longer row first.
     */
    private static function tile_columns(int $count): int
    {
        return $count > 4 ? intdiv($count + 1, 2) : $count;
    }

    /**
     * One chart's view: its caption, column headers and rows in display order with their text and bar width.
     *
     * @return array{id: string, title: string, label_heading: string, value_heading: string, rows: list<array{label: string, text: string, width: string}>}
     */
    private static function chart(Chart $chart, string $id): array
    {
        $rows = $chart->rows;

        if ($chart->sort === Chart::SORT_DESCENDING) {
            // usort is stable, so rows with equal values keep the editor's order.
            usort($rows, static fn (Row $a, Row $b): int => $b->value <=> $a->value);
        }

        $widths = BarScale::widths(array_map(static fn (Row $row): float => $row->value, $rows), $chart->unit);
        $out = [];

        foreach ($rows as $index => $row) {
            $out[] = [
                'label' => $row->label,
                'text' => $row->display !== '' ? $row->display : NumberFormat::format($row->value, $chart->unit),
                'width' => self::percent($widths[$index]),
            ];
        }

        return [
            'id' => $id,
            'title' => $chart->title,
            'label_heading' => $chart->label_heading !== '' ? $chart->label_heading : __('Item', 'uamswp-infographic'),
            'value_heading' => $chart->value_heading !== '' ? $chart->value_heading : __('Value', 'uamswp-infographic'),
            'rows' => $out,
        ];
    }

    /**
     * A width as a CSS percentage: "89.47%".
     */
    private static function percent(float $width): string
    {
        // A float becomes a string the same way in every locale since PHP 8.0, and
        // BarScale has already rounded it to two places.
        return $width.'%';
    }

    /**
     * A warning as the sentence editors read in the preview.
     */
    public static function message(Warning $warning): string
    {
        $args = $warning->args;

        return match ($warning->code) {
            /* translators: 1: tile label, 2: the most tiles a block shows. */
            Warning::TOO_MANY_TILES => sprintf(__('The tile "%1$s" is not shown: a block shows at most %2$d tiles.', 'uamswp-infographic'), ...$args),
            /* translators: %d: the fewest tiles a block should have. */
            Warning::ONE_TILE => sprintf(__('Add another tile: a block needs at least %d tiles, or none.', 'uamswp-infographic'), ...$args),
            /* translators: 1: chart title, 2: the most charts a block shows. */
            Warning::TOO_MANY_CHARTS => sprintf(__('The chart "%1$s" is not shown: a block shows at most %2$d charts.', 'uamswp-infographic'), ...$args),
            /* translators: 1: chart title, 2: row label, 3: the most rows a chart shows. */
            Warning::TOO_MANY_ROWS => sprintf(__('In "%1$s", the row "%2$s" is not shown: a chart shows at most %3$d rows.', 'uamswp-infographic'), ...$args),
            /* translators: %d: the tile's position. */
            Warning::TILE_NO_LABEL => sprintf(__('Tile %d is not shown because it has no label.', 'uamswp-infographic'), ...$args),
            /* translators: %d: the tile's position. */
            Warning::TILE_NO_VALUE => sprintf(__('Tile %d is not shown because it has no value.', 'uamswp-infographic'), ...$args),
            /* translators: %d: the chart's position. */
            Warning::CHART_NO_TITLE => sprintf(__('Chart %d is not shown because it has no title.', 'uamswp-infographic'), ...$args),
            /* translators: 1: chart title, 2: the row's position. */
            Warning::ROW_NO_LABEL => sprintf(__('In "%1$s", row %2$d is not shown because it has no label.', 'uamswp-infographic'), ...$args),
            /* translators: 1: chart title, 2: row label. */
            Warning::ROW_BAD_VALUE => sprintf(__('In "%1$s", the row "%2$s" is not shown: its value must be a number of 0 or more.', 'uamswp-infographic'), ...$args),
            /* translators: 1: chart title, 2: the fewest rows a chart needs. */
            Warning::CHART_TOO_FEW_ROWS => sprintf(__('The chart "%1$s" is not shown: a chart needs at least %2$d rows with a label and a value.', 'uamswp-infographic'), ...$args),
            Warning::URL_INVALID => __('The source link is not shown: it must start with http:// or https://.', 'uamswp-infographic'),
            Warning::DATE_INVALID => __('The "as of" date is not shown: use a real date or month.', 'uamswp-infographic'),
            Warning::SOURCE_MISSING => __('Add the source of these numbers.', 'uamswp-infographic'),
            Warning::DATE_MISSING => __('Add the date these numbers were true.', 'uamswp-infographic'),
            Warning::MORE_INCOMPLETE => __('The link under the numbers is not shown: it needs both button text and a link.', 'uamswp-infographic'),
            Warning::MORE_URL_INVALID => __('The link under the numbers is not shown: it must start with http:// or https://.', 'uamswp-infographic'),
            Warning::HEADING_MISSING => __('Add a heading. Screen reader users find the block by it.', 'uamswp-infographic'),
            Warning::EMPTY => __('Add a tile or a chart.', 'uamswp-infographic'),
            default => $warning->code,
        };
    }
}
