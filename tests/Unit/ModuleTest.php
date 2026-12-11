<?php

/**
 * UAMSWeb\Infographic\Module.
 *
 * @see includes/Module.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\Infographic\Block;
use UAMSWeb\Infographic\Module;

require_once __DIR__.'/Doubles/WP_Post.php';

it('offers the theme\'s three light backgrounds and two widths, as Filtered List does', function (): void {
    Functions\stubTranslationFunctions();

    expect(Module::backgrounds())->toBe(['bg-white' => 'White', 'bg-gray' => 'Gray', 'bg-auto' => 'Auto'])
        ->and(Module::widths())->toBe(['wide' => 'Wide (1020px)', 'content' => 'Content (630px)']);
});

it('falls back to Auto and Wide for a value it does not offer', function (mixed $value): void {
    expect(Module::background($value))->toBe('bg-auto')
        ->and(Module::width($value))->toBe('wide');
})->with(['bg-vivid', 'huge', '', null, 3, [['bg-gray']]]);

it('keeps an offered value', function (): void {
    expect(Module::background('bg-gray'))->toBe('bg-gray')
        ->and(Module::background('bg-white'))->toBe('bg-white')
        ->and(Module::width('content'))->toBe('content');
});

it('adds the block to the Marketing Landing Page allowlist only', function (): void {
    $post = new WP_Post('templates/marketing.php');
    $context = new stdClass;
    $context->post = $post;
    Functions\when('get_page_template_slug')->alias(static fn (WP_Post $post): string => $post->page_template);

    expect(Module::allow_on_templates(['core/paragraph'], $post))->toBe(['core/paragraph', Block::NAME])
        ->and(Module::allow_on_templates(true, $post))->toBeTrue()
        ->and(Module::allow_on_templates(['core/paragraph'], $context))->toBe(['core/paragraph', Block::NAME])
        ->and(Module::allow_on_templates(['core/paragraph', Block::NAME], $post))->toBe(['core/paragraph', Block::NAME])
        ->and(Module::allow_on_templates(['core/paragraph'], null))->toBe(['core/paragraph'])
        ->and(Module::allow_on_templates(['core/paragraph'], new WP_Post('')))->toBe(['core/paragraph']);
});
