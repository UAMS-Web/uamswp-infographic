<?php

/**
 * UAMSWeb\Infographic\Renderer and templates/infographic.php: gate cases 7 and 8, and cases 11 and 12.
 *
 * @see includes/Renderer.php
 * @see templates/infographic.php
 */

declare(strict_types=1);

use UAMSWeb\Infographic\Model\Warning;
use UAMSWeb\Infographic\Renderer;
use UAMSWeb\Infographic\Tests\Support\Json;

it('renders basic.json as a labeled section with tiles, a table and a source line', function (): void {
    $html = parse_html(render_attributes(load_fixture('basic')));
    $section = $html->first('//section');

    expect($section)->not->toBeNull();

    $label_id = (string) $section?->getAttribute('aria-labelledby');

    expect($label_id)->toBe('ig-test-h')
        ->and($html->text('//h2[@id="'.$label_id.'"]'))->toBe('Graduate education at a glance')
        ->and((string) $section?->getAttribute('class'))->toContain('uamswp-ig uams-module alignfull bg-gray uamswp-ig--wide')
        ->and($html->count('//section//ul[@class="uamswp-ig__tiles uamswp-ig__tiles--4"]/li'))->toBe(4)
        ->and($html->count('//table'))->toBe(1)
        ->and($html->count('//table//tbody/tr/th[@scope="row"]'))->toBe(3)
        ->and($html->count('//table//thead//th[@scope="col"]'))->toBe(2)
        ->and($html->count('//span[contains(@class,"uamswp-ig__bar")][@aria-hidden="true"]'))->toBe(3)
        ->and($html->count('//span[contains(@class,"uamswp-ig__bar")][not(@aria-hidden="true")]'))->toBe(0)
        ->and($html->text('//p[@class="uamswp-ig__source"]'))->toBe('Source: UAMS Office of the Registrar, as of Dec. 11, 2026.')
        ->and($html->text('//p[@class="uamswp-ig__source"]/a[@href="https://www.uams.edu/registrar/"]'))->toBe('UAMS Office of the Registrar');
});

it('labels each table by its caption and writes values and widths from the model', function (): void {
    $html = parse_html(render_attributes(load_fixture('basic')));

    expect($html->attributes('//figure/table', 'aria-labelledby'))->toBe($html->attributes('//figure/figcaption', 'id'))
        ->and($html->texts('//figure/figcaption'))->toBe(['Programs by college'])
        ->and($html->attributes('//span[contains(@class,"uamswp-ig__bar")]', 'style'))->toBe(['--w:100%', '--w:89.47%', '--w:78.95%'])
        ->and($html->texts('//span[@class="uamswp-ig__num"]'))->toBe(['19', '17', '15'])
        ->and($html->texts('//thead//th'))->toBe(['College', 'Programs']);
});

it('heads the table "Item" and "Value" when the chart names no headings', function (): void {
    $attributes = ['heading' => 'H', 'charts' => [['title' => 'T', 'rows' => [
        ['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2],
    ]]]];

    expect(parse_html(render_attributes($attributes))->texts('//thead//th'))->toBe(['Item', 'Value']);
});

it('reads each tile as one phrase, value then label', function (): void {
    $html = parse_html(render_attributes(load_fixture('basic')));

    expect($html->texts('//li[@class="uamswp-ig__tile"]/p[@class="uamswp-ig__stat"]')[1] ?? null)->toBe('1,652 students enrolled');
});

it('splits more than four tiles over two rows, the longer row first', function (int $count, int $columns): void {
    $tiles = array_map(static fn (int $i): array => ['value' => (string) $i, 'label' => 'T'.$i], range(1, $count));
    $html = parse_html(render_attributes(['tiles' => $tiles]));

    expect($html->attributes('//ul', 'class'))->toBe(['uamswp-ig__tiles uamswp-ig__tiles--'.$columns]);
})->with([[1, 1], [2, 2], [3, 3], [4, 4], [5, 3], [6, 3], [7, 4], [8, 4]]);

it('puts the link under the source line, with its extra words after the button text', function (): void {
    $html = parse_html(render_attributes(load_fixture('basic')));

    expect($html->attributes('//div[@class="uamswp-ig__inner"]/*[last()]', 'class'))->toBe(['uamswp-ig__more more'])
        ->and($html->text('//div[contains(@class,"uamswp-ig__more")]/p'))->toBe('Want to know more about our programs?')
        ->and($html->text('//a[contains(@class,"uamswp-ig__more-link")][@href="https://www.uams.edu/academics/"]'))->toBe('See all programs at the UAMS Graduate School')
        ->and($html->text('//a/span[@class="uamswp-ig__visually-hidden"]'))->toBe('at the UAMS Graduate School');
});

it('shows the button alone when it has no text above it and no extra words', function (): void {
    $html = parse_html(render_attributes(['moreButtonText' => 'See all', 'moreButtonUrl' => 'https://www.uams.edu/']));

    expect($html->count('//div[contains(@class,"uamswp-ig__more")]//p'))->toBe(0)
        ->and($html->text('//a'))->toBe('See all')
        ->and($html->count('//a/span'))->toBe(0);
});

it('shows no link when none is set', function (): void {
    expect(parse_html(render_attributes(load_fixture('empty')))->count('//*[contains(@class,"uamswp-ig__more")]'))->toBe(0);
});

it('escapes hostile input everywhere, leaving the planted strings as text only', function (): void {
    $markup = render_attributes(load_fixture('hostile'));
    $html = parse_html($markup);

    expect($markup)->not->toContain('<script')
        ->and($markup)->not->toContain('<img')
        ->and($markup)->not->toContain('onerror=')
        ->and($markup)->not->toContain('onclick=')
        ->and($markup)->not->toContain('onmouseover=')
        ->and($markup)->not->toContain('javascript:')
        ->and($html->count('//script | //img | //*[@onerror] | //*[@onclick] | //*[@onmouseover]'))->toBe(0)
        // Tags are stripped from plain-text fields; the attribute-breaking `">` survives, as text.
        ->and($html->count('//body//text()[contains(., \'">alert(1)\')]'))->toBe(14);

    // Every element is one the template writes: no attribute was broken open into a new tag.
    $tags = array_values(array_unique(array_map(static fn (DOMElement $el): string => $el->tagName, $html->elements('//body//*'))));
    sort($tags);

    expect($tags)->toBe(['a', 'div', 'em', 'figcaption', 'figure', 'h2', 'li', 'p', 'section', 'span', 'table', 'tbody', 'td', 'th', 'thead', 'tr', 'ul']);
});

it('shows rows largest first in a descending chart and in the entered order otherwise', function (): void {
    $dollars = load_fixture('dollars');
    expect(parse_html(render_attributes($dollars))->texts('//tbody/tr/th'))->toBe(['Federal', 'Private foundations', 'State']);

    $charts = $dollars['charts'];
    expect($charts)->toBeArray();
    $chart = is_array($charts) && is_array($charts[0] ?? null) ? $charts[0] : [];
    $chart['sort'] = 'entered';
    $dollars['charts'] = [$chart];

    expect(parse_html(render_attributes($dollars))->texts('//tbody/tr/th'))->toBe(['State', 'Federal', 'Private foundations']);
});

it('keeps equal values in the entered order when sorting', function (): void {
    $attributes = ['charts' => [['title' => 'T', 'sort' => 'descending', 'rows' => [
        ['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2], ['label' => 'c', 'value' => 2],
    ]]]];

    expect(parse_html(render_attributes($attributes))->texts('//tbody/tr/th'))->toBe(['b', 'c', 'a']);
});

it('shows a row\'s display text in place of its formatted value, and scales by the value', function (): void {
    $html = parse_html(render_attributes(load_fixture('dollars')));

    expect($html->texts('//span[@class="uamswp-ig__num"]'))->toBe(['$2.7 million', '$1,250,000', '$450,000'])
        ->and($html->attributes('//span[contains(@class,"uamswp-ig__bar")]', 'style'))->toBe(['--w:100%', '--w:46.3%', '--w:16.67%']);
});

it('draws percent bars against 100', function (): void {
    $html = parse_html(render_attributes(load_fixture('percent')));

    expect($html->attributes('//span[contains(@class,"uamswp-ig__bar")]', 'style'))->toBe(['--w:56.2%', '--w:40%', '--w:3.8%'])
        ->and($html->texts('//span[@class="uamswp-ig__num"]'))->toBe(['56.2%', '40%', '3.8%']);
});

it('renders empty.json as its heading and source line only', function (): void {
    $html = parse_html(render_attributes(load_fixture('empty')));

    expect(array_map(static fn (DOMElement $el): string => $el->tagName, $html->elements('//div[@class="uamswp-ig__inner"]/*')))->toBe(['h2', 'p'])
        ->and($html->text('//div[@class="uamswp-ig__inner"]/p'))->toBe('Source: UAMS Office of Institutional Research, as of Sept. 3, 2026.');
});

it('shows warnings in the editor preview only', function (): void {
    $front = parse_html(render_attributes(load_fixture('empty')));
    $preview = parse_html(render_attributes(load_fixture('empty'), true));

    expect($front->count('//*[contains(@class,"uamswp-ig__warnings")]'))->toBe(0)
        ->and($preview->text('//div[contains(@class,"uamswp-ig__warnings")][@role="note"]//li'))->toBe('Add a tile or a chart.');
});

it('spells out a month-precision date', function (): void {
    expect(parse_html(render_attributes(load_fixture('month-date')))->text('//p[@class="uamswp-ig__source"]'))
        ->toBe('Source: UAMS College of Nursing, as of December 2026.');
});

it('writes the source line from whichever parts are present', function (array $attributes, ?string $expected): void {
    $html = parse_html(render_attributes(Json::object($attributes + ['heading' => 'H', 'tiles' => [['value' => '1', 'label' => 'x']]])));

    expect($html->text('//p[@class="uamswp-ig__source"]'))->toBe($expected);
})->with([
    'name only' => [['sourceText' => 'UAMS'], 'Source: UAMS.'],
    'date only' => [['asOf' => '2026-12-11'], 'As of Dec. 11, 2026.'],
    'neither' => [[], null],
]);

it('prints an item\'s own source under it, and the block\'s line for the rest', function (): void {
    $html = parse_html(render_attributes(load_fixture('item-sources')));

    expect(array_map(static fn (DOMElement $li): ?string => parse_html((string) $li->ownerDocument?->saveHTML($li))->text('//p[@class="uamswp-ig__item-source"]'), $html->elements('//li')))->toBe([
        null,
        'Source: UAMS Office of Research and Innovation, Division of Sponsored Programs Administration, as of June 2026.',
        'Source: UAMS Office of the Registrar, as of Sept. 3, 2026.',
        'Source: Arkansas State Board of Nursing, as of Dec. 31, 2025.',
    ])
        ->and($html->count('//figure[1]/p'))->toBe(0)
        ->and($html->text('//figure[2]/table/following-sibling::p[@class="uamswp-ig__item-source"]'))->toBe('Source: UAMS Office of Research, as of June 2026.')
        ->and($html->attributes('//li//a | //figure//a', 'href'))->toBe(['https://research.uams.edu/', 'https://www.uams.edu/registrar/', 'https://research.uams.edu/'])
        ->and($html->text('//p[@class="uamswp-ig__source"]'))->toBe('Unless noted, source: UAMS Office of the Registrar, as of Dec. 11, 2026.');
});

it('prints no line for the block when every item has its own', function (array $block): void {
    $html = parse_html(render_attributes(Json::object($block + load_fixture('own-sources'))));

    expect($html->count('//p[@class="uamswp-ig__item-source"]'))->toBe(3)
        ->and($html->count('//p[@class="uamswp-ig__source"]'))->toBe(0);
})->with([
    'block fields empty' => [[]],
    'block fields filled in' => [['sourceText' => 'UAMS', 'asOf' => '2026-12-11']],
]);

it('writes one item\'s line and the block\'s from whichever parts are present', function (array $item, array $block, ?string $own, ?string $shared): void {
    $tiles = [['value' => '1', 'label' => 'a'] + $item, ['value' => '2', 'label' => 'b']];
    $html = parse_html(render_attributes(Json::object($block + ['tiles' => $tiles])));

    expect($html->text('//p[@class="uamswp-ig__item-source"]'))->toBe($own)
        ->and($html->text('//p[@class="uamswp-ig__source"]'))->toBe($shared);
})->with([
    'its own source never takes the block\'s date' => [['sourceText' => 'X'], ['sourceText' => 'UAMS', 'asOf' => '2026-12'], 'Source: X.', 'Unless noted, source: UAMS, as of December 2026.'],
    'a bad date never becomes the block\'s date' => [['asOf' => 'soon'], ['sourceText' => 'UAMS', 'asOf' => '2026-12'], 'Source: UAMS.', 'Unless noted, source: UAMS, as of December 2026.'],
    'the block has a name only' => [['asOf' => '2026-06'], ['sourceText' => 'UAMS'], 'Source: UAMS, as of June 2026.', 'Unless noted, source: UAMS.'],
    'the block has a date only' => [['asOf' => '2026-06'], ['asOf' => '2026-12'], 'As of June 2026.', 'Unless noted, as of December 2026.'],
    'the block has neither' => [['asOf' => '2026-06'], [], 'As of June 2026.', null],
    'nothing to print for the item' => [['asOf' => 'soon'], ['asOf' => '2026-12'], null, 'Unless noted, as of December 2026.'],
]);

it('hides the heading visually but keeps it labeling the section', function (): void {
    $html = parse_html(render_attributes(['heading' => 'Hidden', 'hideHeading' => true, 'headingLevel' => 3] + load_fixture('empty')));

    expect($html->attributes('//h3', 'class')[0] ?? '')->toContain('uamswp-ig__visually-hidden')
        ->and($html->attributes('//section', 'aria-labelledby'))->toBe($html->attributes('//h3', 'id'));
});

it('leaves a section with no heading unlabeled rather than pointing at nothing', function (): void {
    $html = parse_html(render_attributes(['heading' => ''] + load_fixture('empty')));

    expect($html->count('//section[@aria-labelledby]'))->toBe(0)
        ->and($html->count('//section'))->toBe(1)
        ->and($html->count('//h2'))->toBe(0);
});

it('turns every warning code into a sentence', function (): void {
    stub_wordpress_output();

    foreach ((new ReflectionClass(Warning::class))->getConstants() as $code) {
        assert(is_string($code));
        $message = Renderer::message(new Warning($code, ['A', 'B', 3]));

        expect($message)->not->toBe($code)->and($message)->toEndWith('.');
    }
});
