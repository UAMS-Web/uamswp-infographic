<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic\Model;

defined('ABSPATH') || exit;

/**
 * One horizontal bar chart, rendered as a table.
 */
final readonly class Chart
{
    /** The chart's numbers are plain numbers; bars scale to the largest. */
    public const UNIT_NUMBER = 'number';

    /** The chart's numbers are percentages; bars scale to 100. */
    public const UNIT_PERCENT = 'percent';

    /** The chart's numbers are dollar amounts; bars scale to the largest. */
    public const UNIT_DOLLARS = 'dollars';

    /** Rows keep the order the editor entered them in. */
    public const SORT_ENTERED = 'entered';

    /** Rows are shown largest first. */
    public const SORT_DESCENDING = 'descending';

    /**
     * @param  string  $title  The chart's caption; never empty.
     * @param  string  $unit  One of the UNIT_ constants.
     * @param  string  $sort  One of the SORT_ constants.
     * @param  string  $label_heading  The visually hidden header of the label column, or "" for the Renderer's default.
     * @param  string  $value_heading  The visually hidden header of the value column, or "" for the Renderer's default.
     * @param  list<Row>  $rows  2 to 12 rows, in the order the editor entered them.
     * @param  ?Source  $source  The chart's own source or date as typed, or null when it uses the block's.
     */
    public function __construct(
        public string $title,
        public string $unit,
        public string $sort,
        public string $label_heading,
        public string $value_heading,
        public array $rows,
        public ?Source $source,
    ) {}

    /**
     * The units a chart can have.
     *
     * @return list<string>
     */
    public static function units(): array
    {
        return [self::UNIT_NUMBER, self::UNIT_PERCENT, self::UNIT_DOLLARS];
    }

    /**
     * The orders a chart can sort its rows in.
     *
     * @return list<string>
     */
    public static function sorts(): array
    {
        return [self::SORT_ENTERED, self::SORT_DESCENDING];
    }
}
