<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic\Model;

defined('ABSPATH') || exit;

/**
 * The optional link under the numbers: a button, with a line of text above it.
 */
final readonly class More
{
    /**
     * @param  string  $text  The line above the button, or "".
     * @param  string  $label  The button's words.
     * @param  string  $url  An http or https link.
     * @param  string  $description  Words screen readers hear after the button's, or "".
     */
    public function __construct(
        public string $text,
        public string $label,
        public string $url,
        public string $description,
    ) {}
}
