<?php

/**
 * A WP_Post double, for the Unit suite, which loads no WordPress.
 *
 * It carries only the page template, which the mocked get_page_template_slug() reads.
 */

declare(strict_types=1);

if (! class_exists('WP_Post')) {
    final class WP_Post
    {
        public function __construct(public string $page_template = '') {}
    }
}
