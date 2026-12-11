<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic;

defined('ABSPATH') || exit;

/**
 * The inline markup an intro or a tile's detail may carry. Pure: no WordPress calls.
 *
 * Keeps `strong`, `em` and `a` with an http, https, mailto, root-relative or
 * fragment `href`, and nothing else: every other tag is unwrapped to its
 * text, `script`, `style` and the like are dropped with their content, and
 * every attribute but a link's `href` is removed. The template still passes
 * the result through `wp_kses()` with the same allowance.
 *
 * It reads the markup with its own small tokenizer rather than libxml, whose
 * HTML parser differs between builds: one drops all text after a bare `<`.
 * A closing tag closes the nearest open element of its name and every element
 * opened inside it; a closing tag with nothing to close is ignored; whatever
 * is still open at the end is closed there.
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
        // Comments and declarations, tags, runs of text, and a `<` that opens no tag, which is text.
        preg_match_all(
            '/(?<skip><!--.*?(?:-->|$)|<[!?][^>]*>)|(?<tag><\/?[a-zA-Z][^>]*>)|(?<text>[^<]+|<)/s',
            $html,
            $tokens,
            PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL
        );

        $root = '';
        /** @var list<array{tag: string, href: ?string, out: string}> $open */
        $open = [];

        foreach ($tokens as $token) {
            if ($token['text'] !== null) {
                self::append($root, $open, self::text($token['text']));
            } elseif ($token['tag'] !== null) {
                self::tag($root, $open, $token['tag']);
            }
        }

        self::close_from($root, $open, 0);

        return trim($root);
    }

    /**
     * Text, decoded and escaped again, so an entity and the character it names come out the same.
     */
    private static function text(string $text): string
    {
        return htmlspecialchars(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Add cleaned markup to the innermost open element, or to the result when none is open.
     *
     * @param  list<array{tag: string, href: ?string, out: string}>  $open
     */
    private static function append(string &$root, array &$open, string $markup): void
    {
        if ($open === []) {
            $root .= $markup;

            return;
        }

        $element = array_pop($open);
        $element['out'] .= $markup;
        $open[] = $element;
    }

    /**
     * Apply one tag: open an element, or close the nearest open one of its name and all opened inside it.
     *
     * @param  list<array{tag: string, href: ?string, out: string}>  $open
     */
    private static function tag(string &$root, array &$open, string $token): void
    {
        preg_match('/^<\/?(?<name>[a-zA-Z][a-zA-Z0-9-]*)/', $token, $match);
        // Every token here matched this pattern when it was split off, so the fallback never applies.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $name = strtolower($match['name'] ?? '');

        if (! str_starts_with($token, '</')) {
            $open[] = ['tag' => $name, 'href' => self::href(self::attribute($token, 'href')), 'out' => ''];

            return;
        }

        // Tag names begin with a letter, so no two compare as numbers and a loose search finds the same positions.
        // @pest-mutate-ignore: TrueToFalse
        $positions = array_keys(array_column($open, 'tag'), $name, true);

        if ($positions !== []) {
            self::close_from($root, $open, $positions[count($positions) - 1]);
        }
    }

    /**
     * Close the open element at a position and every element opened inside it, innermost first,
     * adding their cleaned markup to the element that stays open around them, or to the result.
     *
     * The elements are taken off the stack before the loop, so it runs once per element whatever
     * happens inside it: a loop that tested the stack could run forever if a change stopped it shrinking.
     *
     * @param  list<array{tag: string, href: ?string, out: string}>  $open
     */
    private static function close_from(string &$root, array &$open, int $at): void
    {
        $markup = '';

        foreach (array_reverse(array_splice($open, $at)) as $element) {
            $markup = self::render($element['tag'], $element['href'], $element['out'].$markup);
        }

        self::append($root, $open, $markup);
    }

    /**
     * One closed element's markup, from its tag, its link target and its cleaned content.
     */
    private static function render(string $tag, ?string $href, string $inner): string
    {
        if (in_array($tag, ['script', 'style', 'template', 'noscript', 'iframe', 'object'], true)) {
            return '';
        }

        if ($tag === 'strong' || $tag === 'em') {
            return $inner === '' ? '' : '<'.$tag.'>'.$inner.'</'.$tag.'>';
        }

        if ($tag === 'a' && $href !== null) {
            return '<a href="'.htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8').'">'.$inner.'</a>';
        }

        return $inner;
    }

    /**
     * An attribute's value from a tag, entities decoded, or '' when it is absent.
     */
    private static function attribute(string $tag, string $name): string
    {
        $pattern = '/(?:^|[\s\/])'.$name.'\s*=\s*(?:"(?<double>[^"]*)"|\'(?<single>[^\']*)\'|(?<bare>[^\s"\'>]+))/i';

        preg_match($pattern, $tag, $match, PREG_UNMATCHED_AS_NULL);

        // With no such attribute every group is null. An absent target and a refused one both leave a link unwrapped.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        return html_entity_decode($match['double'] ?? $match['single'] ?? $match['bare'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * A link target the block allows, or null.
     */
    private static function href(string $href): ?string
    {
        $href = trim($href);

        // Whitespace and controls, and a backslash, which browsers read as a
        // slash: `/\host` would be a link to another host, not a root path.
        // An empty target falls through to the scheme check, which refuses it.
        if (preg_match('/[\x00-\x20\\\\]/', $href) === 1) {
            return null;
        }

        if (str_starts_with($href, '#') || (str_starts_with($href, '/') && ! str_starts_with($href, '//'))) {
            return $href;
        }

        $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto'], true) ? $href : null;
    }
}
