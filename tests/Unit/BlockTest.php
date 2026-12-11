<?php

/**
 * UAMSWeb\Infographic\Block, with WordPress mocked.
 *
 * @see includes/Block.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\Infographic\Block;

beforeEach(function (): void {
    if (! defined('UAMSWP_INFOGRAPHIC_FILE')) {
        define('UAMSWP_INFOGRAPHIC_FILE', '/plugins/uamswp-infographic/uamswp-infographic.php');
        define('UAMSWP_INFOGRAPHIC_VERSION', '0.1.0');
    }
});

it('registers the block from its block.json with a render callback', function (): void {
    Functions\when('wp_styles')->justReturn((object) ['registered' => []]);
    Functions\expect('register_block_type')
        ->once()
        ->with('/plugins/uamswp-infographic/blocks/infographic', ['render_callback' => [Block::class, 'render']]);

    Block::register();
});

it('declares the block name block.json declares', function (): void {
    $json = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/blocks/infographic/block.json'), true);

    expect($json['name'])->toBe(Block::NAME)
        ->and($json['apiVersion'])->toBe(3)
        ->and(array_keys($json['attributes']))->toBe([
            'heading', 'headingLevel', 'hideHeading', 'intro', 'tiles', 'charts',
            'sourceText', 'sourceUrl', 'asOf', 'backgroundColor', 'contentWidth',
        ]);
});

it('renders through the Sanitizer and Renderer, with the wrapper attributes WordPress builds', function (): void {
    stub_wordpress_output();
    Functions\expect('wp_unique_id')->once()->with('uamswp-ig-')->andReturn('uamswp-ig-7');
    Functions\when('sanitize_html_class')->returnArg();
    Functions\when('wp_is_serving_rest_request')->justReturn(false);
    Functions\when('current_user_can')->justReturn(true);
    Functions\expect('get_block_wrapper_attributes')
        ->once()
        ->with(['class' => 'uamswp-ig uams-module alignfull bg-gray uamswp-ig--wide', 'aria-labelledby' => 'uamswp-ig-7-h', 'id' => 'stats'])
        ->andReturn('class="wp-block-uamswp-infographic uamswp-ig" id="stats" aria-labelledby="uamswp-ig-7-h"');

    $html = Block::render(['anchor' => 'stats'] + load_fixture('basic'));

    expect($html)->toContain('<section class="wp-block-uamswp-infographic uamswp-ig" id="stats" aria-labelledby="uamswp-ig-7-h">')
        ->and($html)->toContain('id="uamswp-ig-7-h"')
        ->and($html)->toContain('id="uamswp-ig-7-c1"')
        ->and($html)->not->toContain('uamswp-ig__warnings');
});

it('shows warnings only in a REST render for someone who can edit posts', function (bool $rest, bool $can_edit, bool $shown): void {
    Functions\when('wp_is_serving_rest_request')->justReturn($rest);
    Functions\when('current_user_can')->justReturn($can_edit);

    expect(Block::is_editor_preview())->toBe($shown);
})->with([
    'editor preview' => [true, true, true],
    'REST, no edit rights' => [true, false, false],
    'front end, editor logged in' => [false, true, false],
]);

it('hands the editor its choices and limits from PHP', function (): void {
    Functions\stubTranslationFunctions();
    Functions\when('wp_json_encode')->alias(static fn (mixed $data): string => (string) json_encode($data));
    Functions\expect('wp_set_script_translations')->once()->with(Block::EDITOR_HANDLE, 'uamswp-infographic', '/plugins/uamswp-infographic/languages');
    Functions\expect('wp_add_inline_script')
        ->once()
        ->with(Block::EDITOR_HANDLE, Mockery::on(static function (string $script): bool {
            $data = json_decode(substr($script, strlen('window.uamswpInfographic = '), -1), true);

            return str_starts_with($script, 'window.uamswpInfographic = ')
                && $data['limits'] === ['tiles' => 8, 'charts' => 3, 'rows' => 12, 'minRows' => 2]
                && $data['backgrounds'][2] === ['value' => 'bg-auto', 'label' => 'Auto']
                && $data['widths'][1] === ['value' => 'content', 'label' => 'Content (630px)'];
        }), 'before');

    Block::editor_data();
});
