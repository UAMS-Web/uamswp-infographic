<?php

/**
 * One source line: "Source: Name, as of Dec. 11, 2026."
 *
 * Printed under the numbers for the whole block, and under a tile or chart
 * that names its own. The line has a name, a date or both.
 *
 * @var array{text: string, url: string, date: string, has_exceptions: bool} $uamswp_infographic_source
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

if ($uamswp_infographic_source['text'] === '') {
    if ($uamswp_infographic_source['has_exceptions']) {
        /* translators: %s: the date the numbers were true, such as "Dec. 11, 2026". Some tiles or charts show their own. */
        printf(esc_html__('Unless noted, as of %s.', 'uamswp-infographic'), esc_html($uamswp_infographic_source['date']));
    } else {
        /* translators: %s: the date the numbers were true, such as "Dec. 11, 2026". */
        printf(esc_html__('As of %s.', 'uamswp-infographic'), esc_html($uamswp_infographic_source['date']));
    }

    return;
}

$uamswp_infographic_name = $uamswp_infographic_source['url'] !== ''
    ? '<a href="'.esc_url($uamswp_infographic_source['url']).'">'.esc_html($uamswp_infographic_source['text']).'</a>'
    : esc_html($uamswp_infographic_source['text']);

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- the name is built from escaped parts above.
if ($uamswp_infographic_source['has_exceptions'] && $uamswp_infographic_source['date'] !== '') {
    /* translators: 1: the source's name, 2: the date the numbers were true, such as "Dec. 11, 2026". Some tiles or charts show their own. */
    printf(esc_html__('Unless noted, source: %1$s, as of %2$s.', 'uamswp-infographic'), $uamswp_infographic_name, esc_html($uamswp_infographic_source['date']));
} elseif ($uamswp_infographic_source['has_exceptions']) {
    /* translators: %s: the source's name. Some tiles or charts show their own. */
    printf(esc_html__('Unless noted, source: %s.', 'uamswp-infographic'), $uamswp_infographic_name);
} elseif ($uamswp_infographic_source['date'] !== '') {
    /* translators: 1: the source's name, 2: the date the numbers were true, such as "Dec. 11, 2026". */
    printf(esc_html__('Source: %1$s, as of %2$s.', 'uamswp-infographic'), $uamswp_infographic_name, esc_html($uamswp_infographic_source['date']));
} else {
    /* translators: %s: the source's name. */
    printf(esc_html__('Source: %s.', 'uamswp-infographic'), $uamswp_infographic_name);
}
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
