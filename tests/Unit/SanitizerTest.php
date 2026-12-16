<?php

/**
 * UAMSWeb\Infographic\Sanitizer: gate case 6 and the rules behind it.
 *
 * @see includes/Sanitizer.php
 */

declare(strict_types=1);

use UAMSWeb\Infographic\Model\Chart;
use UAMSWeb\Infographic\Model\Infographic;
use UAMSWeb\Infographic\Model\More;
use UAMSWeb\Infographic\Model\Row;
use UAMSWeb\Infographic\Model\Source;
use UAMSWeb\Infographic\Model\Tile;
use UAMSWeb\Infographic\Model\Warning;
use UAMSWeb\Infographic\Sanitizer;
use UAMSWeb\Infographic\Tests\Support\Json;

/**
 * The warning codes in a result, in order.
 *
 * @param  array{infographic: Infographic, warnings: list<Warning>}  $result
 * @return list<string>
 */
function warning_codes(array $result): array
{
    return array_map(static fn (Warning $warning): string => $warning->code, $result['warnings']);
}

it('keeps 8 tiles, 3 charts and 12 rows, with one warning per item dropped', function (): void {
    $result = Sanitizer::sanitize(load_fixture('limits'));
    $infographic = $result['infographic'];

    expect($infographic->tiles)->toHaveCount(8)
        ->and($infographic->tiles[7]->label)->toBe('Tile 8')
        ->and($infographic->charts)->toHaveCount(3)
        ->and(array_map(static fn (Chart $chart): string => $chart->title, $infographic->charts))->toBe(['Long chart', 'Chart two', 'Chart three'])
        ->and($infographic->charts[0]->rows)->toHaveCount(12)
        ->and($infographic->charts[0]->rows[11]->label)->toBe('Long chart row 12')
        ->and(warning_codes($result))->toBe([
            Warning::TOO_MANY_TILES, Warning::TOO_MANY_TILES,
            Warning::TOO_MANY_ROWS, Warning::TOO_MANY_ROWS,
            Warning::TOO_MANY_CHARTS,
        ])
        ->and($result['warnings'][0]->args)->toBe(['Tile 9', 8])
        ->and($result['warnings'][3]->args)->toBe(['Long chart', 'Long chart row 14', 12])
        ->and($result['warnings'][4]->args)->toBe(['Chart four', 3]);
});

it('drops each invalid item with a warning, and none of the dropped values survive', function (): void {
    $result = Sanitizer::sanitize(load_fixture('invalid'));
    $infographic = $result['infographic'];

    expect($infographic->tiles)->toHaveCount(1)
        ->and($infographic->tiles[0]->label)->toBe('valid tile')
        ->and($infographic->charts)->toHaveCount(1)
        ->and(array_map(static fn (Row $row): string => $row->label, $infographic->charts[0]->rows))->toBe(['Good one', 'Good two'])
        ->and($infographic->charts[0]->rows[1]->value)->toBe(1200.0)
        ->and($infographic->charts[0]->unit)->toBe('number')
        ->and($infographic->charts[0]->sort)->toBe('entered')
        ->and($infographic->heading_level)->toBe(2)
        ->and($infographic->source->url)->toBe('')
        ->and($infographic->source->as_of)->toBe('')
        ->and($infographic->background)->toBe('bg-auto')
        ->and($infographic->width)->toBe('wide')
        ->and(warning_codes($result))->toBe([
            Warning::TILE_NO_LABEL, Warning::ONE_TILE,
            Warning::ROW_BAD_VALUE, Warning::ROW_BAD_VALUE, Warning::ROW_NO_LABEL,
            Warning::CHART_NO_TITLE,
            Warning::URL_INVALID, Warning::DATE_INVALID,
        ]);

    expect(array_map(static fn (Warning $warning): array => $warning->args, $result['warnings']))->toBe([
        [1], [2],
        ['Mixed rows', 'Negative'], ['Mixed rows', 'Text'], ['Mixed rows', 3],
        [2],
        [], [],
    ]);

    expect(serialize($infographic))->not->toContain('PLANTED')
        ->and(serialize($infographic))->not->toContain('-5');
});

it('drops a chart left with fewer than two rows', function (): void {
    $result = Sanitizer::sanitize([
        'heading' => 'H',
        'charts' => [['title' => 'One row', 'rows' => [['label' => 'a', 'value' => 1], ['label' => '', 'value' => 2]]]],
        'sourceText' => 'S',
        'asOf' => '2026-12',
    ]);

    expect($result['infographic']->charts)->toBe([])
        ->and(warning_codes($result))->toBe([Warning::ROW_NO_LABEL, Warning::CHART_TOO_FEW_ROWS, Warning::EMPTY])
        ->and($result['warnings'][0]->args)->toBe(['One row', 2])
        ->and($result['warnings'][1]->args)->toBe(['One row', 2]);
});

it('keeps checking the charts after one it drops', function (array $dropped): void {
    $valid = ['title' => 'Kept', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]];
    $charts = Sanitizer::sanitize(['charts' => [$dropped, $valid]])['infographic']->charts;

    expect(array_map(static fn (Chart $chart): string => $chart->title, $charts))->toBe(['Kept']);
})->with([
    'no title' => [['title' => '', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]]],
    'too few rows' => [['title' => 'Short', 'rows' => [['label' => 'a', 'value' => 1]]]],
]);

it('checks items before applying the limit, so an invalid tile does not take a place', function (): void {
    $tiles = array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, 8));
    array_unshift($tiles, ['value' => '0', 'label' => '']);

    $result = Sanitizer::sanitize(['tiles' => $tiles]);

    expect($result['infographic']->tiles)->toHaveCount(8)
        ->and(warning_codes($result))->not->toContain(Warning::TOO_MANY_TILES);
});

it('drops a tile with no value and keeps checking the tiles after it', function (): void {
    $result = Sanitizer::sanitize(['tiles' => [['value' => ' ', 'label' => 'programs'], ['value' => 1652, 'label' => 'students']]]);

    expect(array_map(static fn (Tile $tile): string => $tile->value.' '.$tile->label, $result['infographic']->tiles))->toBe(['1652 students'])
        ->and(warning_codes($result))->toContain(Warning::TILE_NO_VALUE)
        ->and($result['warnings'][0]->args)->toBe([1]);
});

it('warns about a single tile and still keeps it', function (int $count, bool $warned): void {
    $tiles = $count === 0 ? [] : array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, $count));
    $result = Sanitizer::sanitize(['tiles' => $tiles]);
    $found = array_values(array_filter($result['warnings'], static fn (Warning $warning): bool => $warning->code === Warning::ONE_TILE));

    expect($result['infographic']->tiles)->toHaveCount($count)
        ->and(array_map(static fn (Warning $warning): array => $warning->args, $found))->toBe($warned ? [[2]] : []);
})->with([[0, false], [1, true], [2, false], [8, false]]);

it('counts only the tiles it can show toward the two a block needs', function (): void {
    $result = Sanitizer::sanitize(['tiles' => [['value' => '1', 'label' => 'a'], ['value' => '2', 'label' => '']]]);

    expect(warning_codes($result))->toContain(Warning::ONE_TILE);
});

it('keeps the link under the numbers when it has button text and a web address', function (): void {
    $more = Sanitizer::sanitize([
        'moreText' => ' Want <b>more</b>? ', 'moreButtonText' => 'See all', 'moreButtonUrl' => 'https://www.uams.edu/', 'moreButtonDescription' => 'programs',
    ])['infographic']->more;

    expect($more)->toEqual(new More('Want more?', 'See all', 'https://www.uams.edu/', 'programs'));
});

it('drops an unusable link under the numbers, with a warning when any part was filled in', function (array $attributes, array $expected): void {
    $result = Sanitizer::sanitize(Json::object($attributes + ['heading' => 'H', 'sourceText' => 'S', 'asOf' => '2026-12', 'tiles' => [['value' => '1', 'label' => 'a'], ['value' => '2', 'label' => 'b']]]));

    expect($result['infographic']->more)->toBeNull()
        ->and(warning_codes($result))->toBe($expected);
})->with([
    // Codes, not the Warning constants: a data set is built when the file loads, so a constant the base lacks stops the whole file there.
    'nothing' => [[], []],
    'text only' => [['moreText' => 'x'], ['more_incomplete']],
    'button text only' => [['moreButtonText' => 'x'], ['more_incomplete']],
    'link only' => [['moreButtonUrl' => 'https://www.uams.edu/'], ['more_incomplete']],
    'extra words only' => [['moreButtonDescription' => 'x'], ['more_incomplete']],
    'not a web address' => [['moreButtonText' => 'x', 'moreButtonUrl' => 'javascript:alert(1)'], ['more_url_invalid']],
]);

it('warns that a block is empty only when it has neither tiles nor charts', function (): void {
    expect(warning_codes(Sanitizer::sanitize(['tiles' => [['value' => '1', 'label' => 'x']]])))->not->toContain(Warning::EMPTY)
        ->and(warning_codes(Sanitizer::sanitize(['charts' => [['title' => 'T', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]]]])))->not->toContain(Warning::EMPTY);
});

it('shows the heading unless asked to hide it, and keeps an offered content width', function (): void {
    expect(Sanitizer::sanitize([])['infographic']->hide_heading)->toBeFalse()
        ->and(Sanitizer::sanitize(['hideHeading' => true])['infographic']->hide_heading)->toBeTrue()
        ->and(Sanitizer::sanitize(['contentWidth' => 'content'])['infographic']->width)->toBe('content')
        ->and(Sanitizer::sanitize(['backgroundColor' => 'bg-gray'])['infographic']->background)->toBe('bg-gray');
});

it('drops plain text that is not valid UTF-8', function (): void {
    expect(Sanitizer::sanitize(['heading' => "Bad \xff text"])['infographic']->heading)->toBe('');
});

it('warns about a missing heading, source, date and content', function (): void {
    expect(warning_codes(Sanitizer::sanitize([])))->toBe([
        Warning::SOURCE_MISSING, Warning::DATE_MISSING, Warning::HEADING_MISSING, Warning::EMPTY,
    ]);
});

it('accepts a heading level from 2 to 5 and falls back to 2', function (mixed $level, int $expected): void {
    expect(Sanitizer::sanitize(['headingLevel' => $level])['infographic']->heading_level)->toBe($expected);
})->with([[2, 2], [3, 3], [4, 4], [5, 5], ['3', 3], ['4', 4], [1, 2], [6, 2], ['h3', 2], ['3a', 2], [null, 2], [3.0, 2]]);

it('strips tags from plain-text fields and keeps inline tags in the intro and details', function (): void {
    $infographic = Sanitizer::sanitize([
        'heading' => '<b>Bold</b>   heading',
        'intro' => 'An <em>intro</em><script>x</script>',
        'tiles' => [['value' => '<i>62</i>', 'label' => 'programs', 'detail' => '<strong>six</strong> colleges']],
    ])['infographic'];

    expect($infographic->heading)->toBe('Bold heading')
        ->and($infographic->intro)->toBe('An <em>intro</em>')
        ->and($infographic->tiles[0]->value)->toBe('62')
        ->and($infographic->tiles[0]->detail)->toBe('<strong>six</strong> colleges');
});

it('keeps an http or https source link and drops any other', function (string $url, string $expected): void {
    expect(Sanitizer::sanitize(['sourceUrl' => $url])['infographic']->source->url)->toBe($expected);
})->with([
    ['https://www.uams.edu/registrar/', 'https://www.uams.edu/registrar/'],
    ['http://www.uams.edu/', 'http://www.uams.edu/'],
    ['javascript:alert(1)', ''],
    ['ftp://files.example/', ''],
    ['/registrar/', ''],
    ['https://', ''],
    ['https://x.example/"><script>', ''],
    ['HTTPS://www.uams.edu/', 'HTTPS://www.uams.edu/'],
    ['http:example', ''],
    ['http://', ''],
    ['see https://www.uams.edu/', ''],
]);

it('keeps a tile\'s or chart\'s own source, and null when it has none', function (): void {
    $infographic = Sanitizer::sanitize(load_fixture('item-sources'))['infographic'];
    $research = new Source('UAMS Office of Research', 'https://research.uams.edu/', '2026-06');

    expect($infographic->tiles[0]->source)->toBeNull()
        ->and($infographic->tiles[2]->source)->toEqual(new Source('', '', '2026-09-03'))
        ->and($infographic->charts[0]->source)->toBeNull()
        ->and($infographic->charts[1]->source)->toEqual($research)
        ->and($infographic->item_sources())->toHaveCount(6)
        ->and($infographic->item_sources()[5])->toEqual($research);
});

it('checks an item\'s own source and names the item in each warning', function (array $fields, ?array $expected, array $codes): void {
    $tiles = [['value' => '1', 'label' => 'Named'] + $fields, ['value' => '2', 'label' => 'b']];
    $result = Sanitizer::sanitize(['heading' => 'H', 'sourceText' => 'S', 'asOf' => '2026-12', 'tiles' => $tiles]);

    $source = $result['infographic']->tiles[0]->source;

    expect($source instanceof Source ? [$source->text, $source->url, $source->as_of] : null)->toBe($expected)
        ->and(warning_codes($result))->toBe($codes);

    foreach ($result['warnings'] as $warning) {
        expect($warning->args)->toBe(['Named']);
    }
})->with([
    // Plain values, not Source objects or Warning constants: a data set is built when the file loads, before a class can be mutated.
    'nothing' => [['sourceText' => ' ', 'sourceUrl' => '', 'asOf' => ''], null, []],
    'wrong types' => [['sourceText' => ['x'], 'sourceUrl' => null, 'asOf' => true], null, []],
    'all three' => [['sourceText' => ' <b>X</b> ', 'sourceUrl' => 'https://x.example/', 'asOf' => '2026-06-01'], ['X', 'https://x.example/', '2026-06-01'], []],
    'a date only' => [['asOf' => '2026-06'], ['', '', '2026-06'], []],
    'a source with no date' => [['sourceText' => 'X'], ['X', '', ''], ['item_date_missing']],
    'a source with a bad date' => [['sourceText' => 'X', 'asOf' => 'soon'], ['X', '', ''], ['item_date_invalid']],
    'a bad date only' => [['asOf' => 'soon'], ['', '', ''], ['item_date_invalid']],
    'a link with no source' => [['sourceUrl' => 'https://x.example/'], null, ['item_link_alone']],
    'a link with no source and a date' => [['sourceUrl' => 'https://x.example/', 'asOf' => '2026-06'], ['', '', '2026-06'], ['item_link_alone']],
    'a bad link' => [['sourceText' => 'X', 'sourceUrl' => 'javascript:alert(1)', 'asOf' => '2026-06'], ['X', '', '2026-06'], ['item_url_invalid']],
]);

it('asks for the block\'s own source and date only while an item uses them', function (array $tiles, array $expected): void {
    $tiles = array_map(static fn (int $i): array => ['value' => '1', 'label' => 'T'.$i] + Json::object($tiles[$i]), array_keys($tiles));

    expect(warning_codes(Sanitizer::sanitize(['heading' => 'H', 'tiles' => $tiles])))->toBe($expected);
})->with([
    'every item has both' => [[['sourceText' => 'X', 'asOf' => '2026-06'], ['sourceText' => 'Y', 'asOf' => '2026-07']], []],
    'every item has a date, one has no source' => [[['asOf' => '2026-07'], ['sourceText' => 'X', 'asOf' => '2026-06']], ['source_missing']],
    'one item has neither, first' => [[[], ['sourceText' => 'X', 'asOf' => '2026-06']], ['source_missing', 'date_missing']],
    'one item has neither, last' => [[['sourceText' => 'X', 'asOf' => '2026-06'], []], ['source_missing', 'date_missing']],
]);

it('counts a chart among the items that use the block\'s source', function (): void {
    $chart = ['title' => 'T', 'rows' => [['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2]]];

    expect(warning_codes(Sanitizer::sanitize(['heading' => 'H', 'charts' => [$chart]])))->toBe(['source_missing', 'date_missing'])
        ->and(warning_codes(Sanitizer::sanitize(['heading' => 'H', 'charts' => [['sourceText' => 'X', 'asOf' => '2026-06'] + $chart]])))->toBe([]);
});

it('reports a block date that is not real even when no item uses it', function (): void {
    expect(warning_codes(Sanitizer::sanitize(['asOf' => 'soon'] + load_fixture('own-sources'))))->toBe(['date_invalid']);
});

it('ignores attributes of the wrong type', function (): void {
    $result = Sanitizer::sanitize([
        'heading' => ['array'],
        'tiles' => 'not a list',
        'charts' => [null, 'x', 5],
        'hideHeading' => 'yes',
        'backgroundColor' => 7,
    ]);

    expect($result['infographic']->heading)->toBe('')
        ->and($result['infographic']->tiles)->toBe([])
        ->and($result['infographic']->charts)->toBe([])
        ->and($result['infographic']->hide_heading)->toBeFalse()
        ->and($result['infographic']->background)->toBe('bg-auto');
});

it('reads numeric text and rejects negative, infinite and non-numeric values', function (mixed $value, ?float $expected): void {
    $rows = [['label' => 'a', 'value' => $value], ['label' => 'b', 'value' => 1]];
    $charts = Sanitizer::sanitize(['charts' => [['title' => 'T', 'rows' => $rows]]])['infographic']->charts;

    if ($expected === null) {
        expect($charts)->toBe([]);
    } else {
        expect($charts[0]->rows[0]->value)->toBe($expected);
    }
})->with([
    [7, 7.0], [7.5, 7.5], ['1,652', 1652.0], [' 12 ', 12.0], ['0', 0.0],
    [-1, null], ['-1', null], ['twelve', null], [INF, null], [true, null], [null, null], ['', null],
]);
