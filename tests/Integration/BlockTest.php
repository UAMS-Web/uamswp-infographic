<?php

/**
 * The block inside a real WordPress: registration, do_blocks() output, escaping and the editor preview.
 */

declare(strict_types=1);

namespace UAMSWeb\Infographic\Tests\Integration;

use DOMDocument;
use DOMElement;
use DOMXPath;
use UAMSWeb\Infographic\Block;
use UAMSWeb\Infographic\Module;
use UAMSWeb\Infographic\Tests\Support\IntegrationTestCase;
use WP_Block_Editor_Context;
use WP_Block_Type_Registry;
use WP_REST_Request;

final class BlockTest extends IntegrationTestCase
{
    /**
     * A fixture's attributes, from tests/Fixtures.
     *
     * @return array<string, mixed>
     */
    private static function fixture(string $name): array
    {
        $data = json_decode((string) file_get_contents(dirname(__DIR__).'/Fixtures/'.$name.'.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /**
     * Post content holding one Infographic block with these attributes, rendered by WordPress.
     *
     * @param  array<string, mixed>  $attributes
     */
    private static function render(array $attributes): string
    {
        return do_blocks('<!-- wp:uamswp/infographic '.wp_json_encode($attributes).' /-->');
    }

    private static function parse(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    public function test_the_block_is_registered_from_block_json(): void
    {
        $block = WP_Block_Type_Registry::get_instance()->get_registered(Block::NAME);

        $this->assertNotNull($block);
        $this->assertIsArray($block->attributes);
        $this->assertSame([], $block->attributes['tiles']['default']);
        $this->assertSame(2, $block->attributes['headingLevel']['default']);
        $this->assertSame(Module::DEFAULT_BACKGROUND, $block->attributes['backgroundColor']['default']);
        $this->assertSame(Module::DEFAULT_WIDTH, $block->attributes['contentWidth']['default']);
        $this->assertArrayHasKey('anchor', $block->attributes);
        $this->assertArrayHasKey('className', $block->attributes);
        $this->assertFalse(block_has_support($block, 'align'));
        $this->assertContains(Block::EDITOR_HANDLE, $block->editor_script_handles);
        $this->assertTrue(wp_script_is(Block::EDITOR_HANDLE, 'registered'));
        $this->assertSame(
            (string) filemtime(dirname(__DIR__, 2).'/blocks/infographic/style.css'),
            wp_styles()->registered['uamswp-infographic-style']->ver
        );
    }

    public function test_basic_json_renders_through_do_blocks_as_a_labeled_section(): void
    {
        $xpath = self::parse(self::render(self::fixture('basic')));
        $section = $xpath->query('//section')->item(0);

        $this->assertInstanceOf(DOMElement::class, $section);
        $this->assertStringContainsString('wp-block-uamswp-infographic', $section->getAttribute('class'));
        $this->assertStringContainsString('uams-module alignfull bg-gray uamswp-ig--wide', $section->getAttribute('class'));
        $this->assertSame('Graduate education at a glance', $xpath->query('//h2[@id="'.$section->getAttribute('aria-labelledby').'"]')->item(0)?->textContent);
        $this->assertSame(4, $xpath->query('//ul[@class="uamswp-ig__tiles"]/li')->length);
        $this->assertSame(3, $xpath->query('//table//th[@scope="row"]')->length);
        $this->assertSame('Our programs by the numbers, for the 2026-27 academic year.', $xpath->query('//p[@class="uamswp-ig__intro"]')->item(0)?->textContent);
        $this->assertSame(1, $xpath->query('//p[@class="uamswp-ig__intro"]/strong')->length);
        $this->assertSame(
            'Source: UAMS Office of the Registrar, as of Dec. 11, 2026.',
            trim((string) preg_replace('/\s+/', ' ', $xpath->query('//p[@class="uamswp-ig__source"]')->item(0)?->textContent ?? ''))
        );
    }

    public function test_the_anchor_and_extra_class_reach_the_wrapper(): void
    {
        $section = self::parse(self::render(['anchor' => 'by-the-numbers', 'className' => 'is-style-test'] + self::fixture('empty')))->query('//section')->item(0);

        $this->assertInstanceOf(DOMElement::class, $section);
        $this->assertSame('by-the-numbers', $section->getAttribute('id'));
        $this->assertStringContainsString('is-style-test', $section->getAttribute('class'));
    }

    public function test_hostile_input_renders_escaped_through_the_real_wordpress_functions(): void
    {
        $html = self::render(self::fixture('hostile'));
        $xpath = self::parse($html);

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertSame(0, $xpath->query('//script | //img | //*[@onerror] | //*[@onclick] | //*[@onmouseover]')->length);
        $this->assertSame(9, $xpath->query('//body//text()[contains(., \'">alert(1)\')]')->length);
        $this->assertSame(0, $xpath->query('//p[@class="uamswp-ig__source"]/a')->length);
    }

    public function test_a_visitor_never_sees_warnings(): void
    {
        $editor = self::factory()->user->create(['role' => 'editor']);
        $this->assertIsInt($editor);
        wp_set_current_user($editor);

        $this->assertStringNotContainsString('uamswp-ig__warnings', self::render(self::fixture('invalid')));
    }

    public function test_the_editor_preview_shows_warnings_to_an_editor(): void
    {
        $editor = self::factory()->user->create(['role' => 'editor']);
        $this->assertIsInt($editor);
        wp_set_current_user($editor);
        $post = self::factory()->post->create(['post_author' => $editor]);

        // rest_do_request() runs the endpoint in-process and does not define REST_REQUEST, which a
        // real request to the endpoint does; wp_is_serving_rest_request() reads it. Defined for the
        // rest of this process, so this test runs after every test that renders as a visitor.
        if (! defined('REST_REQUEST')) {
            define('REST_REQUEST', true);
        }

        $request = new WP_REST_Request('POST', '/wp/v2/block-renderer/'.Block::NAME);
        $request->set_param('context', 'edit');
        $request->set_param('post_id', $post);
        $request->set_param('attributes', self::fixture('empty'));
        $response = rest_do_request($request);

        $this->assertSame(200, $response->get_status());
        $data = $response->get_data();
        $this->assertIsArray($data);
        $this->assertStringContainsString('Add a tile or a chart.', (string) $data['rendered']);
        $this->assertStringContainsString('role="note"', (string) $data['rendered']);
    }

    public function test_the_editor_gets_its_choices_and_limits(): void
    {
        do_action('enqueue_block_editor_assets');
        $before = wp_scripts()->get_data(Block::EDITOR_HANDLE, 'before');

        $this->assertIsArray($before);
        $this->assertStringContainsString('window.uamswpInfographic = ', implode("\n", $before));
        $this->assertStringContainsString('"limits":{"tiles":8,"charts":3,"rows":12,"minRows":2}', implode("\n", $before));
    }

    /**
     * The UAMS 2020 theme replaces the Marketing Landing Page template's allowed blocks at priority 110.
     */
    public function test_the_block_joins_a_template_allowlist_set_after_the_default(): void
    {
        $theme_allowlist = static fn (mixed $allowed, WP_Block_Editor_Context $context): mixed => $context->post !== null
            && get_page_template_slug($context->post) === Module::MARKETING_TEMPLATE ? ['acf/cta', 'acf/link-list'] : $allowed;
        add_filter('allowed_block_types_all', $theme_allowlist, 110, 2);

        $marketing = self::factory()->post->create(['post_type' => 'page']);
        $this->assertIsInt($marketing);
        update_post_meta($marketing, '_wp_page_template', Module::MARKETING_TEMPLATE);
        $plain = self::factory()->post->create(['post_type' => 'page']);
        $this->assertIsInt($plain);

        $on_marketing = get_allowed_block_types(new WP_Block_Editor_Context(['post' => get_post($marketing)]));
        $on_plain = get_allowed_block_types(new WP_Block_Editor_Context(['post' => get_post($plain)]));

        remove_filter('allowed_block_types_all', $theme_allowlist, 110);

        $this->assertSame(['acf/cta', 'acf/link-list', Block::NAME], $on_marketing);
        $this->assertTrue($on_plain);
    }

    public function test_uninstall_leaves_post_content_alone_and_removes_the_version_option(): void
    {
        add_option('uamswp_infographic_version', '0.1.0');
        $post = self::factory()->post->create(['post_content' => '<!-- wp:uamswp/infographic {"heading":"Kept"} /-->']);

        if (! defined('WP_UNINSTALL_PLUGIN')) {
            define('WP_UNINSTALL_PLUGIN', 'uamswp-infographic/uamswp-infographic.php');
        }

        require dirname(__DIR__, 2).'/uninstall.php';

        $this->assertFalse(get_option('uamswp_infographic_version'));
        $this->assertStringContainsString('"heading":"Kept"', (string) get_post_field('post_content', $post));
    }
}
