<?php

/**
 * A PSR-4 autoloader for the plugin's own classes.
 *
 * Sites deploy this plugin from a branch with no build step, so nothing here
 * depends on Composer's `vendor/` directory. A plugin that ships a runtime
 * library commits it and requires its autoloader from here.
 */

declare(strict_types=1);

// The guard runs once, in the Unit bootstrap, before any test and before coverage starts, so no test can reach it.
// @pest-mutate-ignore: BooleanOrToBooleanAnd
defined('ABSPATH') || exit;

/**
 * The file that holds one of the plugin's classes, or null for any other class.
 *
 * A function apart from the autoloader so the Unit suite can check the mapping:
 * there Composer's autoloader loads every class first, and the closure below
 * never runs for a class it has not already loaded.
 */
function uamswp_infographic_class_file(string $class): ?string
{
    $prefix = 'UAMSWeb\\Infographic\\';

    if (! str_starts_with($class, $prefix)) {
        return null;
    }

    return __DIR__.'/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
}

spl_autoload_register(static function (string $class): void {
    $file = uamswp_infographic_class_file($class);

    // The test bootstrap registers this closure before any test, and each mutation makes it call is_readable(null), which throws before a test can catch it; the no-test check scores that untested (UAMS-Web/patches-pest-plugin-mutate#124).
    // @pest-mutate-ignore: NotIdenticalToIdentical,BooleanAndToBooleanOr
    if ($file !== null && is_readable($file)) {
        require_once $file;
    }
});
