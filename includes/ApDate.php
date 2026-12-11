<?php

declare(strict_types=1);

namespace UAMSWeb\Infographic;

defined('ABSPATH') || exit;

/**
 * An "as of" date as AP style writes it. Pure: no WordPress calls.
 *
 * With a day, Jan., Feb., Aug., Sept., Oct., Nov. and Dec. are abbreviated
 * and March through July are spelled out ("Sept. 3, 2026", "May 1, 2026").
 * A month alone is always spelled out ("December 2026").
 */
final class ApDate
{
    /**
     * Each month's form with a day, January first.
     *
     * A method rather than a constant: a constant's value is fixed at compile
     * time, so no test can run it, and mutation testing reports it uncovered.
     *
     * @return list<string>
     */
    private static function with_day(): array
    {
        return ['Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];
    }

    /**
     * Each month's form alone or with a year only, January first.
     *
     * @return list<string>
     */
    private static function alone(): array
    {
        return ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    }

    /**
     * The date as YYYY-MM-DD or YYYY-MM when it is a real calendar date or month, else null.
     */
    public static function normalize(string $value): ?string
    {
        if (preg_match('/^(?<year>\d{4})-(?<month>\d{2})(?:-(?<day>\d{2}))?$/', trim($value), $match) !== 1) {
            return null;
        }

        $year = (int) $match['year'];
        $month = (int) $match['month'];

        if ($month < 1 || $month > 12 || $year < 1) {
            return null;
        }

        if (! isset($match['day'])) {
            return sprintf('%04d-%02d', $year, $month);
        }

        $day = (int) $match['day'];

        return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }

    /**
     * The date in AP style, or null when it does not parse.
     */
    public static function format(string $value): ?string
    {
        $date = self::normalize($value);

        if ($date === null) {
            return null;
        }

        $parts = array_map(intval(...), explode('-', $date));

        if (count($parts) === 2) {
            return self::alone()[$parts[1] - 1].' '.$parts[0];
        }

        return self::with_day()[$parts[1] - 1].' '.$parts[2].', '.$parts[0];
    }
}
