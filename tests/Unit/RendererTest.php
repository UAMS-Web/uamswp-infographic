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

it('renders basic.json as a labeled section with tiles, a table and a source line', function (): void {
    $xpath = parse_html(render_attributes(load_fixture('basic')));

    $section = $xpath->query('//section')->item(0);
    expect($section)->toBeInstanceOf(DOMElement::class);

    $label_id = $section->getAttribute('aria-labelledby');
    $heading = $xpath->query('//h2[@id="'.$label_id.'"]')->item(0);

    expect($label_id)->toBe('ig-test-h')
        ->and($heading?->textContent)->toBe('Graduate education at a glance')
        ->and($section->getAttribute('class'))->toContain('uamswp-ig uams-module alignfull bg-gray uamswp-ig--wide')
        ->and($xpath->query('//section//ul[@class="uamswp-ig__tiles"]/li')->length)->toBe(4)
        ->and($xpath->query('//table')->length)->toBe(1)
        ->and($xpath->query('//table//tbody/tr/th[@scope="row"]')->length)->toBe(3)
        ->and($xpath->query('//table//thead//th[@scope="col"]')->length)->toBe(2)
        ->and($xpath->query('//span[contains(@class,"uamswp-ig__bar")][@aria-hidden="true"]')->length)->toBe(3)
        ->and($xpath->query('//span[contains(@class,"uamswp-ig__bar")][not(@aria-hidden="true")]')->length)->toBe(0);

    $source = trim((string) preg_replace('/\s+/', ' ', $xpath->query('//p[@class="uamswp-ig__source"]')->item(0)?->textContent ?? ''));

    expect($source)->toBe('Source: UAMS Office of the Registrar, as of Dec. 11, 2026.')
        ->and($xpath->query('//p[@class="uamswp-ig__source"]/a[@href="https://www.uams.edu/registrar/"]')->item(0)?->textContent)->toBe('UAMS Office of the Registrar');
});

it('labels each table by its caption and writes values and widths from the model', function (): void {
    $xpath = parse_html(render_attributes(load_fixture('basic')));

    $caption = $xpath->query('//figure/figcaption')->item(0);
    $table = $xpath->query('//figure/table')->item(0);
    $widths = array_map(static fn (DOMElement $bar): string => $bar->getAttribute('style'), iterator_to_array($xpath->query('//span[contains(@class,"uamswp-ig__bar")]')));
    $numbers = array_map(static fn (DOMElement $num): string => $num->textContent, iterator_to_array($xpath->query('//span[@class="uamswp-ig__num"]')));

    expect($table?->getAttribute('aria-labelledby'))->toBe($caption?->getAttribute('id'))
        ->and($caption?->textContent)->toBe('Programs by college')
        ->and($widths)->toBe(['--w:100%', '--w:89.47%', '--w:78.95%'])
        ->and($numbers)->toBe(['19', '17', '15'])
        ->and($xpath->query('//thead//th')->item(0)?->textContent)->toBe('College');
});

it('reads each tile as one phrase, value then label', function (): void {
    $xpath = parse_html(render_attributes(load_fixture('basic')));

    expect($xpath->query('//li[@class="uamswp-ig__tile"]/p[@class="uamswp-ig__stat"]')->item(1)?->textContent)->toBe('1,652 students enrolled');
});

it('escapes hostile input everywhere, leaving the planted strings as text only', function (): void {
    $html = render_attributes(load_fixture('hostile'));
    $xpath = parse_html($html);

    expect($html)->not->toContain('<script')
        ->and($html)->not->toContain('<img')
        ->and($html)->not->toContain('onerror=')
        ->and($html)->not->toContain('onclick=')
        ->and($html)->not->toContain('onmouseover=')
        ->and($html)->not->toContain('javascript:')
        ->and($xpath->query('//script | //img | //*[@onerror] | //*[@onclick] | //*[@onmouseover]')->length)->toBe(0)
        // Tags are stripped from plain-text fields; the attribute-breaking `">` survives, as text.
        ->and($xpath->query('//body//text()[contains(., \'">alert(1)\')]')->length)->toBe(9);

    // Every element is one the template writes: no attribute was broken open into a new tag.
    $tags = array_values(array_unique(array_map(static fn (DOMElement $el): string => $el->tagName, iterator_to_array($xpath->query('//body//*')))));
    sort($tags);

    expect($tags)->toBe(['div', 'em', 'figcaption', 'figure', 'h2', 'li', 'p', 'section', 'span', 'table', 'tbody', 'td', 'th', 'thead', 'tr', 'ul']);
});

it('shows rows largest first in a descending chart and in the entered order otherwise', function (): void {
    $labels = static fn (string $html): array => array_map(
        static fn (DOMElement $th): string => $th->textContent,
        iterator_to_array(parse_html($html)->query('//tbody/tr/th'))
    );

    $dollars = load_fixture('dollars');
    expect($labels(render_attributes($dollars)))->toBe(['Federal', 'Private foundations', 'State']);

    $dollars['charts'][0]['sort'] = 'entered';
    expect($labels(render_attributes($dollars)))->toBe(['State', 'Federal', 'Private foundations']);
});

it('keeps equal values in the entered order when sorting', function (): void {
    $attributes = ['charts' => [['title' => 'T', 'sort' => 'descending', 'rows' => [
        ['label' => 'a', 'value' => 1], ['label' => 'b', 'value' => 2], ['label' => 'c', 'value' => 2],
    ]]]];
    $labels = array_map(static fn (DOMElement $th): string => $th->textContent, iterator_to_array(parse_html(render_attributes($attributes))->query('//tbody/tr/th')));

    expect($labels)->toBe(['b', 'c', 'a']);
});

it('shows a row\'s display text in place of its formatted value, and scales by the value', function (): void {
    $xpath = parse_html(render_attributes(load_fixture('dollars')));
    $numbers = array_map(static fn (DOMElement $num): string => $num->textContent, iterator_to_array($xpath->query('//span[@class="uamswp-ig__num"]')));
    $widths = array_map(static fn (DOMElement $bar): string => $bar->getAttribute('style'), iterator_to_array($xpath->query('//span[contains(@class,"uamswp-ig__bar")]')));

    expect($numbers)->toBe(['$2.7 million', '$1,250,000', '$450,000'])
        ->and($widths)->toBe(['--w:100%', '--w:46.3%', '--w:16.67%']);
});

it('draws percent bars against 100', function (): void {
    $xpath = parse_html(render_attributes(load_fixture('percent')));
    $widths = array_map(static fn (DOMElement $bar): string => $bar->getAttribute('style'), iterator_to_array($xpath->query('//span[contains(@class,"uamswp-ig__bar")]')));
    $numbers = array_map(static fn (DOMElement $num): string => $num->textContent, iterator_to_array($xpath->query('//span[@class="uamswp-ig__num"]')));

    expect($widths)->toBe(['--w:56.2%', '--w:40%', '--w:3.8%'])
        ->and($numbers)->toBe(['56.2%', '40%', '3.8%']);
});

it('renders empty.json as its heading and source line only', function (): void {
    $xpath = parse_html(render_attributes(load_fixture('empty')));
    $inner = $xpath->query('//div[@class="uamswp-ig__inner"]/*');

    expect(array_map(static fn (DOMElement $el): string => $el->tagName, iterator_to_array($inner)))->toBe(['h2', 'p'])
        ->and(trim((string) preg_replace('/\s+/', ' ', $inner->item(1)?->textContent ?? '')))->toBe('Source: UAMS Office of Institutional Research, as of Sept. 3, 2026.');
});

it('shows warnings in the editor preview only', function (): void {
    $front = parse_html(render_attributes(load_fixture('empty')));
    $preview = parse_html(render_attributes(load_fixture('empty'), true));

    expect($front->query('//*[contains(@class,"uamswp-ig__warnings")]')->length)->toBe(0)
        ->and($preview->query('//div[contains(@class,"uamswp-ig__warnings")][@role="note"]//li')->item(0)?->textContent)->toBe('Add a tile or a chart.');
});

it('spells out a month-precision date', function (): void {
    $text = parse_html(render_attributes(load_fixture('month-date')))->query('//p[@class="uamswp-ig__source"]')->item(0)?->textContent ?? '';

    expect(trim((string) preg_replace('/\s+/', ' ', $text)))->toBe('Source: UAMS College of Nursing, as of December 2026.');
});

it('writes the source line from whichever parts are present', function (array $attributes, string $expected): void {
    $text = parse_html(render_attributes($attributes + ['heading' => 'H', 'tiles' => [['value' => '1', 'label' => 'x']]]))->query('//p[@class="uamswp-ig__source"]')->item(0)?->textContent;

    expect($text === null ? null : trim((string) preg_replace('/\s+/', ' ', $text)))->toBe($expected === '' ? null : $expected);
})->with([
    'name only' => [['sourceText' => 'UAMS'], 'Source: UAMS.'],
    'date only' => [['asOf' => '2026-12-11'], 'As of Dec. 11, 2026.'],
    'neither' => [[], ''],
]);

it('hides the heading visually but keeps it labeling the section', function (): void {
    $xpath = parse_html(render_attributes(['heading' => 'Hidden', 'hideHeading' => true, 'headingLevel' => 3] + load_fixture('empty')));
    $heading = $xpath->query('//h3')->item(0);

    expect($heading?->getAttribute('class'))->toContain('uamswp-ig__visually-hidden')
        ->and($xpath->query('//section')->item(0)?->getAttribute('aria-labelledby'))->toBe($heading?->getAttribute('id'));
});

it('leaves a section with no heading unlabeled rather than pointing at nothing', function (): void {
    $xpath = parse_html(render_attributes(['heading' => ''] + load_fixture('empty')));

    expect($xpath->query('//section')->item(0)?->hasAttribute('aria-labelledby'))->toBeFalse()
        ->and($xpath->query('//h2')->length)->toBe(0);
});

it('turns every warning code into a sentence', function (): void {
    stub_wordpress_output();
    $codes = (new ReflectionClass(Warning::class))->getConstants();

    foreach ($codes as $code) {
        $message = Renderer::message(new Warning($code, ['A', 'B', 3]));
        expect($message)->not->toBe($code)->and($message)->toEndWith('.');
    }
});
