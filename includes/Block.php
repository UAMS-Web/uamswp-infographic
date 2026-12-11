<?php

/**
 * The Infographic block: registration and rendering.
 *
 * The block is dynamic. It saves its attributes and PHP builds the markup on
 * every request, so a fix to the markup or the formatting reaches every page
 * without the pages being edited.
 */

declare(strict_types=1);

namespace UAMSWeb\Infographic;

defined('ABSPATH') || exit;

final class Block
{
    /** The block's name, as block.json declares it. */
    public const NAME = 'uamswp/infographic';

    /** The editor script's handle, which WordPress derives from the block name and the `editorScript` field. */
    public const EDITOR_HANDLE = 'uamswp-infographic-editor-script';

    /**
     * Register the block from its block.json, with the PHP render callback.
     */
    public static function register(): void
    {
        register_block_type(
            dirname(UAMSWP_INFOGRAPHIC_FILE).'/blocks/infographic',
            ['render_callback' => [self::class, 'render']]
        );
    }

    /**
     * Build the block's markup.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function render(array $attributes): string
    {
        return '';
    }
}
