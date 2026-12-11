<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

defined('ABSPATH') || exit;

/**
 * The inline markup an intro or a tile's detail may carry. Pure: no WordPress calls.
 *
 * Keeps `strong`, `em` and `a` with an http, https, mailto, root-relative or
 * fragment `href`, and nothing else: every other tag is unwrapped to its
 * text, `script` and `style` are dropped with their content, and every
 * attribute but a link's `href` is removed. The template still passes the
 * result through `wp_kses()` with the same allowance.
 */
final class InlineHtml
{
    /**
     * The tags kept, and the attributes each may keep, in the shape `wp_kses()` takes.
     *
     * @return array<string, array<string, true>>
     */
    public static function allowed(): array
    {
        return [
            'a' => ['href' => true],
            'strong' => [],
            'em' => [],
        ];
    }

    /**
     * Clean a fragment to the allowed markup.
     */
    public static function clean(string $html): string
    {
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementsByTagName('div')->item(0);

        return $root === null ? '' : trim(self::children($root));
    }

    /**
     * The cleaned markup of a node's children.
     */
    private static function children(DOMNode $node): string
    {
        $out = '';

        foreach ($node->childNodes as $child) {
            $out .= self::node($child);
        }

        return $out;
    }

    /**
     * The cleaned markup of one node.
     */
    private static function node(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        if (in_array($tag, ['script', 'style', 'template', 'noscript', 'iframe', 'object'], true)) {
            return '';
        }

        $inner = self::children($node);

        if ($tag === 'strong' || $tag === 'em') {
            return $inner === '' ? '' : '<'.$tag.'>'.$inner.'</'.$tag.'>';
        }

        if ($tag === 'a') {
            $href = self::href($node->getAttribute('href'));

            return $href === null ? $inner : '<a href="'.htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8').'">'.$inner.'</a>';
        }

        return $inner;
    }

    /**
     * A link target the block allows, or null.
     */
    private static function href(string $href): ?string
    {
        $href = trim($href);

        // Whitespace and controls, and a backslash, which browsers read as a
        // slash: `/\host` would be a link to another host, not a root path.
        if ($href === '' || preg_match('/[\x00-\x20\\\\]/', $href) === 1) {
            return null;
        }

        if (str_starts_with($href, '#') || (str_starts_with($href, '/') && ! str_starts_with($href, '//'))) {
            return $href;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto'], true) ? $href : null;
    }
}
