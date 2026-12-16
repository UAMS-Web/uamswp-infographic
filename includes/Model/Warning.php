<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic\Model;

defined('ABSPATH') || exit;

/**
 * Something the Sanitizer dropped or found missing, shown to editors in the preview and never to visitors.
 *
 * The Sanitizer makes no WordPress calls, so it records a code and its
 * values; the Renderer turns them into a translated sentence.
 */
final readonly class Warning
{
    public const TOO_MANY_TILES = 'too_many_tiles';

    public const ONE_TILE = 'one_tile';

    public const TOO_MANY_CHARTS = 'too_many_charts';

    public const TOO_MANY_ROWS = 'too_many_rows';

    public const TILE_NO_LABEL = 'tile_no_label';

    public const TILE_NO_VALUE = 'tile_no_value';

    public const CHART_NO_TITLE = 'chart_no_title';

    public const ROW_NO_LABEL = 'row_no_label';

    public const ROW_BAD_VALUE = 'row_bad_value';

    public const CHART_TOO_FEW_ROWS = 'chart_too_few_rows';

    public const URL_INVALID = 'url_invalid';

    public const DATE_INVALID = 'date_invalid';

    public const SOURCE_MISSING = 'source_missing';

    public const DATE_MISSING = 'date_missing';

    public const ITEM_LINK_ALONE = 'item_link_alone';

    public const ITEM_URL_INVALID = 'item_url_invalid';

    public const ITEM_DATE_MISSING = 'item_date_missing';

    public const ITEM_DATE_INVALID = 'item_date_invalid';

    public const MORE_INCOMPLETE = 'more_incomplete';

    public const MORE_URL_INVALID = 'more_url_invalid';

    public const HEADING_MISSING = 'heading_missing';

    public const EMPTY = 'empty';

    /**
     * @param  string  $code  One of this class's constants.
     * @param  list<int|string>  $args  The values the message names: positions and titles.
     */
    public function __construct(
        public string $code,
        public array $args = [],
    ) {}
}
