<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic;

defined('ABSPATH') || exit;

/**
 * How the block joins the UAMS 2020 theme's block system.
 *
 * The theme's blocks share one frame: a `section.uams-module.alignfull` with
 * a `bg-*` class. The theme's CSS supplies the padding, the spacing between
 * adjacent modules and the white and gray alternation of the Auto
 * background, all keyed to those classes. The choices and their fallback
 * rules are copied from the Filtered List plugin (`UAMS-Web/uamswp-filtered-list`,
 * `includes/Module.php`), so the two blocks offer the same backgrounds and widths.
 */
final class Module
{
    /** The background a block gets when none is set, or when the saved one is not offered. */
    public const DEFAULT_BACKGROUND = 'bg-auto';

    /** The content width a block gets when none is set, or when the saved one is not offered. */
    public const DEFAULT_WIDTH = 'wide';

    /** The theme's Marketing Landing Page template, which allows only a fixed list of blocks. */
    public const MARKETING_TEMPLATE = 'templates/marketing.php';

    /**
     * The background classes offered, in the order the editor lists them.
     *
     * A method rather than a constant: a constant's value is fixed at compile
     * time, so no test can run it, and mutation testing reports it uncovered.
     *
     * @return list<string>
     */
    private static function background_classes(): array
    {
        return ['bg-white', 'bg-gray', 'bg-auto'];
    }

    /**
     * The content widths offered, in the order the editor lists them.
     *
     * @return list<string>
     */
    private static function width_values(): array
    {
        return ['wide', 'content'];
    }

    /**
     * The background choices, class => label.
     *
     * The classes are the theme's, so Auto alternates with the theme's blocks
     * and White and Gray match theirs. Without the theme they style nothing.
     * The theme's vivid colors are not offered: every background keeps dark
     * text on a light panel.
     *
     * @return array<string, string>
     */
    public static function backgrounds(): array
    {
        return array_combine(self::background_classes(), [
            __('White', 'uamswp-infographic'),
            __('Gray', 'uamswp-infographic'),
            __('Auto', 'uamswp-infographic'),
        ]);
    }

    /**
     * The background class to render: the saved one when it is offered, else Auto. Pure.
     */
    public static function background(mixed $value): string
    {
        return is_string($value) && in_array($value, self::background_classes(), true) ? $value : self::DEFAULT_BACKGROUND;
    }

    /**
     * The content width choices, value => label.
     *
     * The background stays full width; the content inside it stops at the
     * theme's wide or content size from its `theme.json` layout, with 1020px
     * and 630px as the fallbacks.
     *
     * @return array<string, string>
     */
    public static function widths(): array
    {
        return array_combine(self::width_values(), [
            __('Wide (1020px)', 'uamswp-infographic'),
            __('Content (630px)', 'uamswp-infographic'),
        ]);
    }

    /**
     * The content width to render: the saved one when it is offered, else Wide. Pure.
     */
    public static function width(mixed $value): string
    {
        return is_string($value) && in_array($value, self::width_values(), true) ? $value : self::DEFAULT_WIDTH;
    }

    /**
     * Add the block to a template's allowlist, where a theme restricts the blocks a template may use.
     *
     * The UAMS 2020 theme replaces the allowed blocks on its Marketing Landing
     * Page template with a fixed list, at priority 110. This runs after it
     * and adds the block to that list. Any other value passes through.
     *
     * @param  mixed  $allowed  Allowed block names, or true or false.
     * @param  mixed  $context  The editor context, or the post on the deprecated `allowed_block_types` filter.
     */
    public static function allow_on_templates(mixed $allowed, mixed $context): mixed
    {
        if (! is_array($allowed) || in_array(Block::NAME, $allowed, true)) {
            return $allowed;
        }

        $post = $context instanceof \WP_Post ? $context : (is_object($context) && property_exists($context, 'post') ? $context->post : null);

        if (! $post instanceof \WP_Post) {
            return $allowed;
        }

        /** @var mixed $templates */
        $templates = apply_filters('uamswp_infographic_allowed_templates', [self::MARKETING_TEMPLATE]);

        if (! is_array($templates) || ! in_array(get_page_template_slug($post), $templates, true)) {
            return $allowed;
        }

        $allowed[] = Block::NAME;

        return $allowed;
    }

    /**
     * Also add the block on the deprecated `allowed_block_types` filter, when a theme still uses it.
     *
     * UAMS 2020 versions before October 2026 set the Marketing Landing Page
     * allowlist on `allowed_block_types`, which WordPress applies after
     * `allowed_block_types_all`. Hooking it only when something already does
     * adds no deprecation notice of its own.
     */
    public static function allow_on_legacy_templates(): void
    {
        if (has_filter('allowed_block_types') !== false) {
            add_filter('allowed_block_types', [self::class, 'allow_on_templates'], 120, 2);
        }
    }
}
