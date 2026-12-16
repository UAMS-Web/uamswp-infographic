<?php

/**
 * Render every fixture to a static HTML page, for the accessibility and reflow check.
 *
 * Runs with no WordPress: the few WordPress functions the Renderer and the
 * template call are shimmed below. Escaping uses htmlspecialchars();
 * wp_kses() passes its input through, because InlineHtml has already
 * reduced the intro and details to the allowed tags. The real WordPress
 * functions are exercised by the Integration suite.
 *
 * Usage: php tests/a11y/render.php <out-dir> [<theme-stylesheet>]
 *
 * With a theme stylesheet (the UAMS 2020 theme's `assets/css/app.css`), each
 * page loads it before the block's own and sets the block after a white
 * theme module, so the Auto background takes the theme's alternating gray.
 * Each fixture is written three times, once per background. Pages already in
 * the output folder are removed first, so the check never reads one left by an
 * earlier run.
 */

declare(strict_types=1);
use UAMSWeb\Infographic\Renderer;
use UAMSWeb\Infographic\Sanitizer;

$root = dirname(__DIR__, 2);
$out = $argv[1] ?? '';
$theme_css = $argv[2] ?? '';

if ($out === '') {
    fwrite(STDERR, "Usage: php tests/a11y/render.php <out-dir> [<theme-stylesheet>]\n");
    exit(2);
}

if ($theme_css !== '' && ! is_readable($theme_css)) {
    fwrite(STDERR, "The theme stylesheet {$theme_css} cannot be read.\n");
    exit(2);
}

define('ABSPATH', $root.'/');

require $root.'/includes/autoload.php';

/**
 * A file URL for a local path, valid on Windows (`C:\\dir`) as well as macOS and Linux.
 */
function file_url(string $path): string
{
    $path = str_replace('\\', '/', $path);

    $encoded = str_replace('%3A', ':', implode('/', array_map(rawurlencode(...), explode('/', $path))));

    return 'file://'.(str_starts_with($path, '/') ? '' : '/').$encoded;
}

function esc_html(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_url(string $url): string
{
    return preg_match('#^https?://#i', $url) === 1 ? htmlspecialchars($url, ENT_QUOTES, 'UTF-8') : '';
}

function __(string $text, string $domain = 'default'): string
{
    return $text;
}

function esc_html__(string $text, string $domain = 'default'): string
{
    return esc_html($text);
}

function esc_html_e(string $text, string $domain = 'default'): void
{
    echo esc_html($text);
}

/**
 * @param  array<string, array<string, true>>  $allowed
 */
function wp_kses(string $html, array $allowed): string
{
    return $html;
}

if (! is_dir($out) && ! mkdir($out, 0777, true) && ! is_dir($out)) {
    fwrite(STDERR, "Cannot create {$out}.\n");
    exit(2);
}

foreach (glob($out.'/*.html') ?: [] as $stale) {
    unlink($stale);
}

$style = $root.'/blocks/infographic/style.css';
$theme_link = $theme_css === '' ? '' : '<link rel="stylesheet" href="'.esc_attr(file_url((string) realpath($theme_css))).'">';
$count = 0;

foreach (glob($root.'/tests/Fixtures/*.json') ?: [] as $file) {
    $name = basename($file, '.json');
    $attributes = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

    foreach (['bg-white', 'bg-gray', 'bg-auto'] as $background) {
        $attributes['backgroundColor'] = $background;
        $result = Sanitizer::sanitize($attributes);
        $wrapper = Renderer::wrapper($result['infographic'], 'ig-'.$name);
        $class = 'wp-block-uamswp-infographic '.$wrapper['class'];

        if (is_string($attributes['className'] ?? null)) {
            $class .= ' '.$attributes['className'];
        }

        $wrapper_attributes = 'class="'.esc_attr($class).'"'.(isset($wrapper['aria-labelledby']) ? ' aria-labelledby="'.esc_attr($wrapper['aria-labelledby']).'"' : '');
        $block = Renderer::render($result['infographic'], [], 'ig-'.$name, $wrapper_attributes, false);

        // The theme's Auto alternation keys on the module before; a white one makes Auto gray, the harder case.
        $before = $theme_css === '' ? '' : '<section class="uams-module bg-white"><div class="container-fluid"><p>Theme module before the block.</p></div></section>';
        $after = $theme_css === '' ? '' : '<section class="uams-module bg-auto"><div class="container-fluid"><p>Theme module after the block.</p></div></section>';
        $planted = '<style>.uamswp-ig-test-low-contrast .uamswp-ig__label{color:#c8c8c8}</style>';

        $page = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>'.esc_html($name.' '.$background).'</title>'.$theme_link
            .'<link rel="stylesheet" href="'.esc_attr(file_url((string) realpath($style))).'">'.$planted.'</head>'
            .'<body><main>'.$before.$block.$after.'</main></body></html>';

        file_put_contents($out.'/'.$name.'--'.$background.'.html', $page);
        $count++;
    }
}

/*
 * One page per tile count, 2 to 8. check.mjs reads where the tiles landed and
 * requires the rows the design asks for.
 */
for ($tiles = 2; $tiles <= 8; $tiles++) {
    $result = Sanitizer::sanitize([
        'heading' => $tiles.' tiles',
        'tiles' => array_map(static fn (int $i): array => ['value' => '$'.$i.'.5 million', 'label' => 'in research funding'], range(1, $tiles)),
        'sourceText' => 'UAMS',
        'asOf' => '2026-12-11',
    ]);
    $wrapper = Renderer::wrapper($result['infographic'], 'ig-rows');
    $block = Renderer::render($result['infographic'], [], 'ig-rows', 'class="'.esc_attr($wrapper['class']).'" aria-labelledby="ig-rows-h"', false);
    $page = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        .'<title>'.$tiles.' tiles</title>'.$theme_link
        .'<link rel="stylesheet" href="'.esc_attr(file_url((string) realpath($style))).'"></head><body><main>'.$block.'</main></body></html>';

    file_put_contents($out.'/tiles-'.$tiles.'.html', $page);
    $count++;
}

/*
 * Case 15: with the theme stylesheet, an Auto block between two of the theme's
 * Section blocks, in the Section block's own markup (blocks/section.php in
 * UAMS-Web/uams-2020). check.mjs reads the three computed backgrounds and
 * requires each to differ from its neighbor.
 */
if ($theme_css !== '') {
    $attributes = json_decode((string) file_get_contents($root.'/tests/Fixtures/basic.json'), true, 512, JSON_THROW_ON_ERROR);
    $attributes['backgroundColor'] = 'bg-auto';
    $result = Sanitizer::sanitize($attributes);
    $wrapper = Renderer::wrapper($result['infographic'], 'ig-auto');
    $block = Renderer::render(
        $result['infographic'],
        [],
        'ig-auto',
        'class="'.esc_attr('wp-block-uamswp-infographic '.$wrapper['class']).'" aria-labelledby="ig-auto-h"',
        false
    );
    $section = static fn (string $background, string $heading): string => '<section class="uams-module section-block block-section alignfull '.$background.'" aria-label="'.$heading.'">'
        .'<div class="container-fluid"><div class="row"><div class="col-12"><h2 class="module-title"><span class="title">'.$heading.'</span></h2></div>'
        .'<div class="module-body"><p>Theme Section block content.</p></div></div></div></section>';

    foreach (['bg-white', 'bg-gray', 'bg-auto'] as $before) {
        $page = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>Auto between Sections after '.$before.'</title>'.$theme_link
            .'<link rel="stylesheet" href="'.esc_attr(file_url((string) realpath($style))).'"></head>'
            .'<body><main class="auto-between">'.$section($before, 'Section before').$block.$section('bg-auto', 'Section after').'</main></body></html>';

        file_put_contents($out.'/auto-between--'.$before.'.html', $page);
        $count++;
    }
}

echo "rendered {$count} page(s) to {$out}\n";
exit($count > 0 ? 0 : 1);
