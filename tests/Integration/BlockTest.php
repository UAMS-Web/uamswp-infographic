<?php

/**
 * The block inside a real WordPress: registration, do_blocks() output, escaping and the editor preview.
 */

declare(strict_types=1);

namespace UAMSWeb\Infographic\Tests\Integration;

use DOMElement;
use LogicException;
use UAMSWeb\Infographic\Block;
use UAMSWeb\Infographic\Module;
use UAMSWeb\Infographic\Tests\Support\Html;
use UAMSWeb\Infographic\Tests\Support\IntegrationTestCase;
use UAMSWeb\Infographic\Tests\Support\Json;
use WP_Block_Editor_Context;
use WP_Block_Type_Registry;
use WP_Post;
use WP_REST_Request;

final class BlockTest extends IntegrationTestCase
{
    /**
     * A fixture's attributes, from tests/Fixtures.
     *
     * @return array<string, mixed>
     */
    private function fixture(string $name): array
    {
        return Json::file(__DIR__.'/../Fixtures/'.$name.'.json');
    }

    /**
     * Post content holding one Infographic block with these attributes, rendered by WordPress.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function render(array $attributes): string
    {
        return do_blocks('<!-- wp:uamswp/infographic '.wp_json_encode($attributes).' /-->');
    }

    private function parse(string $html): Html
    {
        return new Html($html);
    }

    public function test_the_block_is_registered_from_block_json(): void
    {
        $block = WP_Block_Type_Registry::get_instance()->get_registered(Block::NAME);

        $this->assertNotNull($block);
        $this->assertIsArray($block->attributes);
        $this->assertSame([], Json::object($block->attributes['tiles'])['default']);
        $this->assertSame(2, Json::object($block->attributes['headingLevel'])['default']);
        $this->assertSame(Module::DEFAULT_BACKGROUND, Json::object($block->attributes['backgroundColor'])['default']);
        $this->assertSame(Module::DEFAULT_WIDTH, Json::object($block->attributes['contentWidth'])['default']);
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
        $html = $this->parse($this->render($this->fixture('basic')));
        $section = $html->first('//section');

        $this->assertInstanceOf(DOMElement::class, $section);
        $this->assertStringContainsString('wp-block-uamswp-infographic', $section->getAttribute('class'));
        $this->assertStringContainsString('uams-module alignfull bg-gray uamswp-ig--wide', $section->getAttribute('class'));
        $this->assertSame('Graduate education at a glance', $html->text('//h2[@id="'.$section->getAttribute('aria-labelledby').'"]'));
        $this->assertSame(4, $html->count('//ul[@class="uamswp-ig__tiles uamswp-ig__tiles--4"]/li'));
        $this->assertSame(3, $html->count('//table//th[@scope="row"]'));
        $this->assertSame('Our programs by the numbers, for the 2026-27 academic year.', $html->text('//p[contains(@class,"uamswp-ig__intro")]'));
        $this->assertSame(1, $html->count('//p[contains(@class,"uamswp-ig__intro")]/strong'));
        $this->assertSame(
            'Source: UAMS Office of the Registrar, as of Dec. 11, 2026.',
            $html->text('//p[@class="uamswp-ig__source"]')
        );
    }

    public function test_items_with_their_own_source_print_it_and_the_block_says_unless_noted(): void
    {
        $html = $this->parse($this->render($this->fixture('item-sources')));

        $this->assertSame(4, $html->count('//p[@class="uamswp-ig__item-source"]'));
        $this->assertSame('Source: UAMS Office of Research, as of June 2026.', $html->text('//figure/p[@class="uamswp-ig__item-source"]'));
        $this->assertSame('Unless noted, source: UAMS Office of the Registrar, as of Dec. 11, 2026.', $html->text('//p[@class="uamswp-ig__source"]'));
        $this->assertSame(0, $this->parse($this->render($this->fixture('own-sources')))->count('//p[@class="uamswp-ig__source"]'));
    }

    public function test_the_anchor_and_extra_class_reach_the_wrapper(): void
    {
        $section = $this->parse($this->render(['anchor' => 'by-the-numbers', 'className' => 'is-style-test'] + $this->fixture('empty')))->first('//section');

        $this->assertInstanceOf(DOMElement::class, $section);
        $this->assertSame('by-the-numbers', $section->getAttribute('id'));
        $this->assertStringContainsString('is-style-test', $section->getAttribute('class'));
    }

    public function test_hostile_input_renders_escaped_through_the_real_wordpress_functions(): void
    {
        $markup = $this->render($this->fixture('hostile'));
        $html = $this->parse($markup);

        $this->assertStringNotContainsString('<script', $markup);
        $this->assertStringNotContainsString('<img', $markup);
        $this->assertStringNotContainsString('javascript:', $markup);
        $this->assertSame(0, $html->count('//script | //img | //*[@onerror] | //*[@onclick] | //*[@onmouseover]'));
        $this->assertSame(14, $html->count('//body//text()[contains(., \'">alert(1)\')]'));
        $this->assertSame(0, $html->count('//p[@class="uamswp-ig__source"]/a'));
    }

    public function test_a_visitor_never_sees_warnings(): void
    {
        $editor = self::factory()->user->create(['role' => 'editor']);
        $this->assertIsInt($editor);
        wp_set_current_user($editor);

        $this->assertStringNotContainsString('uamswp-ig__warnings', $this->render($this->fixture('invalid')));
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
        $request->set_param('attributes', $this->fixture('empty'));
        $response = rest_do_request($request);

        $this->assertSame(200, $response->get_status());
        $data = $response->get_data();
        $this->assertIsArray($data);
        $this->assertIsString($data['rendered']);
        $this->assertStringContainsString('Add a tile or a chart.', $data['rendered']);
        $this->assertStringContainsString('role="note"', $data['rendered']);
    }

    public function test_the_editor_gets_its_choices_and_limits(): void
    {
        do_action('enqueue_block_editor_assets');
        $before = wp_scripts()->get_data(Block::EDITOR_HANDLE, 'before');

        $this->assertIsArray($before);
        // WordPress may put a false before the first script it was given.
        $script = implode("\n", array_filter($before, is_string(...)));
        $this->assertStringContainsString('window.uamswpInfographic = ', $script);
        $this->assertStringContainsString('"limits":{"tiles":8,"charts":3,"rows":12,"minRows":2,"minTiles":2}', $script);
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
        $post = self::factory()->post->create_and_get(['post_content' => '<!-- wp:uamswp/infographic {"heading":"Kept"} /-->']);

        if (! $post instanceof WP_Post) {
            throw new LogicException('The test post was not created.');
        }

        if (! defined('WP_UNINSTALL_PLUGIN')) {
            define('WP_UNINSTALL_PLUGIN', 'uamswp-infographic/uamswp-infographic.php');
        }

        require dirname(__DIR__, 2).'/uninstall.php';

        $this->assertFalse(get_option('uamswp_infographic_version'));
        $this->assertStringContainsString('"heading":"Kept"', (string) get_post_field('post_content', $post));
    }
}
