<?php

/**
 * Rendered markup, parsed, for tests that ask what it contains.
 */

declare(strict_types=1);

namespace UAMSWeb\Infographic\Tests\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;

/**
 * An HTML fragment parsed into a document, with typed XPath reads.
 *
 * Used by both suites: the Unit suite autoloads it, and the Integration
 * bootstrap requires it.
 */
final readonly class Html
{
    private DOMXPath $xpath;

    public function __construct(string $html)
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $this->xpath = new DOMXPath($document);
    }

    /**
     * Every node an XPath query matches.
     *
     * @return list<DOMNode>
     */
    public function nodes(string $query): array
    {
        $list = $this->xpath->query($query);

        if ($list === false) {
            throw new RuntimeException('Invalid XPath: '.$query);
        }

        $nodes = [];

        foreach ($list as $node) {
            // A namespace node is not a DOMNode, and no query here selects one.
            if ($node instanceof DOMNode) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /**
     * Every element an XPath query matches.
     *
     * @return list<DOMElement>
     */
    public function elements(string $query): array
    {
        return array_values(array_filter($this->nodes($query), static fn (DOMNode $node): bool => $node instanceof DOMElement));
    }

    /**
     * The first element an XPath query matches, or null.
     */
    public function first(string $query): ?DOMElement
    {
        return $this->elements($query)[0] ?? null;
    }

    /**
     * How many nodes an XPath query matches.
     */
    public function count(string $query): int
    {
        return count($this->nodes($query));
    }

    /**
     * The text of each element an XPath query matches.
     *
     * @return list<string>
     */
    public function texts(string $query): array
    {
        return array_map(static fn (DOMElement $element): string => $element->textContent, $this->elements($query));
    }

    /**
     * The text of the first element an XPath query matches, with whitespace collapsed, or null.
     */
    public function text(string $query): ?string
    {
        $element = $this->first($query);

        return $element instanceof DOMElement ? trim((string) preg_replace('/\s+/', ' ', $element->textContent)) : null;
    }

    /**
     * An attribute of each element an XPath query matches.
     *
     * @return list<string>
     */
    public function attributes(string $query, string $name): array
    {
        return array_map(static fn (DOMElement $element): string => $element->getAttribute($name), $this->elements($query));
    }
}
