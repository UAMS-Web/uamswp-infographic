<?php

/**
 * UAMSWeb\Infographic\Block, with WordPress mocked.
 *
 * @see includes/Block.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\Infographic\Block;
use UAMSWeb\Infographic\Tests\Support\Json;

beforeEach(function (): void {
    if (! defined('UAMSWP_INFOGRAPHIC_FILE')) {
        define('UAMSWP_INFOGRAPHIC_FILE', '/plugins/uamswp-infographic/uamswp-infographic.php');
        define('UAMSWP_INFOGRAPHIC_VERSION', '0.1.0');
    }
});

it('registers the block from its block.json with a render callback, then versions its stylesheets', function (): void {
    Functions\expect('wp_styles')->atLeast()->once()->andReturn((object) ['registered' => []]);
    Functions\expect('register_block_type')
        ->once()
        ->with('/plugins/uamswp-infographic/blocks/infographic', ['render_callback' => [Block::class, 'render']]);

    Block::register();
});

it('versions each registered stylesheet by its own file\'s modification time', function (): void {
    $dir = sys_get_temp_dir().'/uamswp-ig-styles-'.getmypid();
    @mkdir($dir);
    file_put_contents($dir.'/style.css', '');
    file_put_contents($dir.'/editor.css', '');
    touch($dir.'/style.css', 1000);
    touch($dir.'/editor.css', 2000);
    clearstatcache();

    $styles = (object) ['registered' => [
        'uamswp-infographic-style' => (object) ['ver' => 'old'],
        'uamswp-infographic-editor-style' => (object) ['ver' => 'old'],
    ]];
    Functions\when('wp_styles')->justReturn($styles);

    Block::version_stylesheets($dir);

    // Read the times back rather than assuming 1000 and 2000: Patchwork's file stream
    // wrapper, which the Unit suite loads, does not pass touch()'s time through exactly.
    $style = (string) filemtime($dir.'/style.css');
    $editor = (string) filemtime($dir.'/editor.css');

    expect($style)->not->toBe($editor)
        ->and($styles->registered['uamswp-infographic-style']->ver)->toBe($style)
        ->and($styles->registered['uamswp-infographic-editor-style']->ver)->toBe($editor);

    unlink($dir.'/style.css');
    unlink($dir.'/editor.css');
    rmdir($dir);
});

it('leaves a stylesheet\'s version alone when its file is missing, and adds no handle', function (): void {
    $dir = sys_get_temp_dir().'/uamswp-ig-styles-missing-'.getmypid();
    @mkdir($dir);
    file_put_contents($dir.'/style.css', '');
    touch($dir.'/style.css', 1000);
    clearstatcache();

    $styles = (object) ['registered' => [
        'uamswp-infographic-editor-style' => (object) ['ver' => 'old'],
    ]];
    Functions\when('wp_styles')->justReturn($styles);

    Block::version_stylesheets($dir);

    expect($styles->registered['uamswp-infographic-editor-style']->ver)->toBe('old')
        ->and(array_keys($styles->registered))->toBe(['uamswp-infographic-editor-style']);

    unlink($dir.'/style.css');
    rmdir($dir);
});

it('declares the block name block.json declares', function (): void {
    $json = Json::file(dirname(__DIR__, 2).'/blocks/infographic/block.json');

    expect($json['name'])->toBe(Block::NAME)
        ->and($json['apiVersion'])->toBe(3)
        ->and(array_keys(Json::object($json['attributes'])))->toBe([
            // WordPress adds `anchor` for the support only since 7.0; before that the editor drops it unless the block declares it.
            'anchor',
            'heading', 'headingLevel', 'hideHeading', 'intro', 'tiles', 'charts',
            'sourceText', 'sourceUrl', 'asOf',
            'moreText', 'moreButtonText', 'moreButtonUrl', 'moreButtonDescription',
            'backgroundColor', 'contentWidth',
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

it('sets no id on the wrapper when the block has no anchor', function (?string $anchor): void {
    stub_wordpress_output();
    Functions\when('wp_unique_id')->justReturn('uamswp-ig-8');
    Functions\when('sanitize_html_class')->justReturn('');
    Functions\when('wp_is_serving_rest_request')->justReturn(false);
    Functions\when('current_user_can')->justReturn(false);
    Functions\expect('get_block_wrapper_attributes')
        ->once()
        ->with(['class' => 'uamswp-ig uams-module alignfull bg-gray uamswp-ig--wide', 'aria-labelledby' => 'uamswp-ig-8-h'])
        ->andReturn('class="uamswp-ig"');

    $attributes = load_fixture('basic');

    if ($anchor !== null) {
        $attributes['anchor'] = $anchor;
    }

    Block::render($attributes);
})->with(['no anchor' => [null], 'an anchor that cleans to nothing' => ['!!']]);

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
            $data = Json::decode(substr($script, strlen('window.uamswpInfographic = '), -1));

            return str_starts_with($script, 'window.uamswpInfographic = ')
                && $data['limits'] === ['tiles' => 8, 'charts' => 3, 'rows' => 12, 'minRows' => 2, 'minTiles' => 2]
                && $data['backgrounds'] === [
                    ['value' => 'bg-white', 'label' => 'White'],
                    ['value' => 'bg-gray', 'label' => 'Gray'],
                    ['value' => 'bg-auto', 'label' => 'Auto'],
                ]
                && $data['widths'] === [
                    ['value' => 'wide', 'label' => 'Wide (1020px)'],
                    ['value' => 'content', 'label' => 'Content (630px)'],
                ];
        }), 'before');

    Block::editor_data();
});
