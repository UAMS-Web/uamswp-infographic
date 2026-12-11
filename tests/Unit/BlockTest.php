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
