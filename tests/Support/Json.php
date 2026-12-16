<?php

/**
 * Decoded JSON with a known shape, for tests that read fixtures, block.json and script data.
 */

declare(strict_types=1);

namespace UAMSWeb\Infographic\Tests\Support;

use UnexpectedValueException;

/**
 * JSON objects as arrays with string keys. Anything else throws, so a test never reads past a wrong shape.
 *
 * Used by both suites: the Unit suite autoloads it, and the Integration
 * bootstrap requires it.
 */
final class Json
{
    /**
     * The JSON object in a file.
     *
     * @return array<string, mixed>
     */
    public static function file(string $path): array
    {
        return self::decode((string) file_get_contents($path));
    }

    /**
     * The JSON object in a string.
     *
     * @return array<string, mixed>
     */
    public static function decode(string $json): array
    {
        return self::object(json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * A decoded value that must be an object.
     *
     * @return array<string, mixed>
     */
    public static function object(mixed $value): array
    {
        if (! is_array($value)) {
            throw new UnexpectedValueException('Expected a JSON object, got '.get_debug_type($value).'.');
        }

        $object = [];

        foreach ($value as $key => $item) {
            if (! is_string($key)) {
                throw new UnexpectedValueException('Expected a JSON object, got a list.');
            }

            $object[$key] = $item;
        }

        return $object;
    }
}
