<?php

/**
 * UAMSWeb\Infographic\Plugin, with WordPress mocked.
 *
 * @see includes/Plugin.php
 */

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use UAMSWeb\Infographic\Block;
use UAMSWeb\Infographic\Module;
use UAMSWeb\Infographic\Plugin;

use function Brain\Monkey\Actions\expectAdded;

beforeEach(function (): void {
    if (! defined('UAMSWP_INFOGRAPHIC_FILE')) {
        define('UAMSWP_INFOGRAPHIC_FILE', '/plugins/uamswp-infographic/uamswp-infographic.php');
        define('UAMSWP_INFOGRAPHIC_VERSION', '0.1.0');
    }
});

it('registers its hooks on boot', function (): void {
    expectAdded('init')->once()->with([Plugin::class, 'load_textdomain']);
    expectAdded('init')->once()->with([Block::class, 'register']);
    expectAdded('enqueue_block_editor_assets')->once()->with([Block::class, 'editor_data']);
    expectAdded('after_setup_theme')->once()->with([Module::class, 'allow_on_legacy_templates']);
    Filters\expectAdded('allowed_block_types_all')->once()->with([Module::class, 'allow_on_templates'], 120, 2);

    Plugin::boot();
});

it('loads the translations from the languages folder', function (): void {
    Functions\when('plugin_basename')->justReturn('uamswp-infographic/uamswp-infographic.php');
    Functions\expect('load_plugin_textdomain')
        ->once()
        ->with('uamswp-infographic', false, 'uamswp-infographic/languages');

    Plugin::load_textdomain();
});

it('records the version on activation and deletes nothing', function (): void {
    Functions\expect('add_option')->once()->with('uamswp_infographic_version', '0.1.0', '', false);
    Functions\expect('delete_option')->never();

    Plugin::activate();
});

it('deletes nothing on deactivation', function (): void {
    Functions\expect('wp_clear_scheduled_hook')->once()->with('uamswp_infographic_cron');
    Functions\expect('delete_option')->never();

    Plugin::deactivate();
});
