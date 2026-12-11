<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic\Model;

defined('ABSPATH') || exit;

/**
 * Where the numbers come from, and the date they were true.
 */
final readonly class Source
{
    /**
     * @param  string  $text  The source's name, or "" when none was given.
     * @param  string  $url  An http or https link for the name, or "".
     * @param  string  $as_of  The date as YYYY-MM-DD or YYYY-MM, or "" when none was given or it did not parse.
     */
    public function __construct(
        public string $text,
        public string $url,
        public string $as_of,
    ) {}
}
