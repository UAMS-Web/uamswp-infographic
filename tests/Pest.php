<?php

/**
 * Pest configuration, for the Unit suite.
 *
 * The Integration suite is class-based PHPUnit 9.6 under tests/Integration, run
 * from its own Composer setup; Pest never loads it.
 */

declare(strict_types=1);
use UAMSWeb\Infographic\Renderer;
use UAMSWeb\Infographic\Sanitizer;

use function Brain\Monkey\setUp;
use function Brain\Monkey\tearDown;

/*
 * Brain Monkey around every test.
 *
 * setUp() defines WordPress' hook functions and arms Patchwork; tearDown()
 * verifies every expectation the test set (a `->once()` that never happened
 * fails here) and removes every mock, so nothing leaks into the next test.
 *
 * The assertion count: Brain Monkey's expectations are Mockery expectations,
 * which PHPUnit does not count. Without adding them, a test whose only check is
 * `Functions\expect(...)->once()` reports as risky, and failOnRisky fails it.
 */
uses()
    ->beforeEach(function (): void {
        setUp();
    })
    ->afterEach(function (): void {
        $this->addToAssertionCount(Mockery::getContainer()->mockery_getExpectationCount());

        tearDown();
    })
    ->in('Unit');

/**
 * A fixture's block attributes, from tests/Fixtures/<name>.json.
 *
 * @return array<string, mixed>
 */
function load_fixture(string $name): array
{
    $json = file_get_contents(__DIR__.'/Fixtures/'.$name.'.json');
    $data = json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR);

    if (! is_array($data)) {
        throw new RuntimeException('Fixture '.$name.' is not a JSON object.');
    }

    return $data;
}

/**
 * Stub the WordPress output functions the Renderer and template call.
 *
 * Escaping and translation come from Brain Monkey's stubs (htmlspecialchars
 * and pass-through). wp_kses() passes its input through, so a test sees what
 * InlineHtml produced; the Integration suite runs the real wp_kses().
 */
function stub_wordpress_output(): void
{
    Brain\Monkey\Functions\stubEscapeFunctions();
    Brain\Monkey\Functions\stubTranslationFunctions();
    Brain\Monkey\Functions\when('wp_kses')->returnArg(1);
}

/**
 * Render a fixture the way Block::render() does, with WordPress stubbed.
 *
 * The wrapper attributes are built here as get_block_wrapper_attributes()
 * would build them: the block's own class first, then the Renderer's.
 *
 * @param  array<string, mixed>  $attributes
 */
function render_attributes(array $attributes, bool $show_warnings = false): string
{
    stub_wordpress_output();

    $result = Sanitizer::sanitize($attributes);
    $wrapper = Renderer::wrapper($result['infographic'], 'ig-test');
    $attrs = 'class="wp-block-uamswp-infographic '.htmlspecialchars($wrapper['class'], ENT_QUOTES).'"';

    if (isset($wrapper['aria-labelledby'])) {
        $attrs .= ' aria-labelledby="'.htmlspecialchars($wrapper['aria-labelledby'], ENT_QUOTES).'"';
    }

    return Renderer::render($result['infographic'], $result['warnings'], 'ig-test', $attrs, $show_warnings);
}

/**
 * Parse rendered markup into an XPath query object.
 */
function parse_html(string $html): DOMXPath
{
    $document = new DOMDocument;
    $previous = libxml_use_internal_errors(true);
    $document->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>');
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return new DOMXPath($document);
}
