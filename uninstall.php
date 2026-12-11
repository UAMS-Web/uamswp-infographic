<?php

/**
 * Runs when the plugin is deleted from the Plugins screen: the one place the
 * plugin removes its data. Activation and deactivation never do.
 */

declare(strict_types=1);

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Delete the plugin's options from the current site.
 */
function uamswp_infographic_remove_site_data(): void
{
    delete_option('uamswp_infographic_version');
}

if (is_multisite()) {
    foreach (get_sites(['number' => 0]) as $uamswp_infographic_site) {
        switch_to_blog((int) $uamswp_infographic_site->blog_id);
        uamswp_infographic_remove_site_data();
        restore_current_blog();
    }
} else {
    uamswp_infographic_remove_site_data();
}
