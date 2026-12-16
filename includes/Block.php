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
        $dir = dirname(UAMSWP_INFOGRAPHIC_FILE).'/blocks/infographic';

        register_block_type($dir, ['render_callback' => [self::class, 'render']]);
        self::version_stylesheets($dir);
    }

    /**
     * Version the block's registered stylesheets by their files' modification times.
     *
     * block.json gives a file stylesheet no version of its own, so WordPress would version it
     * by the WordPress release. Version it by file time, so a changed stylesheet is never served stale.
     */
    public static function version_stylesheets(string $dir): void
    {
        foreach (['style' => 'style.css', 'editor-style' => 'editor.css'] as $suffix => $file) {
            $handle = 'uamswp-infographic-'.$suffix;
            $path = $dir.'/'.$file;

            if (isset(wp_styles()->registered[$handle]) && is_readable($path)) {
                wp_styles()->registered[$handle]->ver = (string) filemtime($path);
            }
        }
    }

    /**
     * Hand the editor script its choices and limits, so they are defined once, in PHP.
     */
    public static function editor_data(): void
    {
        $data = [
            'backgrounds' => self::options(Module::backgrounds()),
            'widths' => self::options(Module::widths()),
            'limits' => [
                'tiles' => Sanitizer::MAX_TILES,
                'charts' => Sanitizer::MAX_CHARTS,
                'rows' => Sanitizer::MAX_ROWS,
                'minRows' => Sanitizer::MIN_ROWS,
                'minTiles' => Sanitizer::MIN_TILES,
            ],
        ];

        wp_add_inline_script(
            self::EDITOR_HANDLE,
            'window.uamswpInfographic = '.wp_json_encode($data).';',
            'before'
        );

        wp_set_script_translations(self::EDITOR_HANDLE, 'uamswp-infographic', dirname(UAMSWP_INFOGRAPHIC_FILE).'/languages');
    }

    /**
     * Choices as the editor's select controls take them.
     *
     * @param  array<string, string>  $choices  value => label
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $choices): array
    {
        $options = [];

        foreach ($choices as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * Build the block's markup.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function render(array $attributes): string
    {
        $result = Sanitizer::sanitize($attributes);
        $id = wp_unique_id('uamswp-ig-');
        $wrapper = Renderer::wrapper($result['infographic'], $id);
        $anchor = is_string($attributes['anchor'] ?? null) ? sanitize_html_class($attributes['anchor']) : '';

        if ($anchor !== '') {
            $wrapper['id'] = $anchor;
        }

        return Renderer::render(
            $result['infographic'],
            $result['warnings'],
            $id,
            get_block_wrapper_attributes($wrapper),
            self::is_editor_preview()
        );
    }

    /**
     * Whether the block is being rendered for the editor's preview, where warnings are shown.
     *
     * The preview comes from the block renderer REST endpoint, which only
     * people who can edit posts may call. Visitors never see a warning.
     */
    public static function is_editor_preview(): bool
    {
        return wp_is_serving_rest_request() && current_user_can('edit_posts');
    }
}
