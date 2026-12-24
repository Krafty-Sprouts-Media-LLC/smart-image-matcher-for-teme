<?php

/**
 * Turns filenames into the words they were named with.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class FileName
{
    /** A picture's filename, without its extension or the size a resized copy gets, such as "-300x200". */
    public static function slug(string $filename): string
    {
        $name = basename(str_replace('\\', '/', trim($filename)));

        return self::withoutSize(self::address((string) preg_replace('/\.[a-z0-9]{2,5}$/i', '', $name)));
    }

    /** An article's address, with every number kept. */
    public static function address(string $slug): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', PlainText::of($slug)), '-');
    }

    /**
     * Without years and seasons: "2026", "2026-27", "2025-2026", and a season
     * such as "26-27" at the end.
     *
     * Only 20xx is a year, because 1911 and 1873 are usually models. A short
     * range counts only when the second number is the next year. The slug is
     * left as it is when fewer than two words would remain.
     */
    public static function withoutYears(string $slug): string
    {
        $left = (string) preg_replace('/(?<=^|-)20\d{2}(?:-(?:20\d{2}|\d{2}))?(?=-|$)/', '', $slug);
        $left = (string) preg_replace_callback(
            '/(?<=^|-)([23]\d)-(\d{2})$/',
            static fn (array $season): string => (int) $season[2] === (int) $season[1] + 1 ? '' : $season[0],
            $left,
        );
        $left = trim((string) preg_replace('/-{2,}/', '-', $left), '-');

        return substr_count($left, '-') >= 1 ? $left : $slug;
    }

    /**
     * Without the number a second copy of a file gets, such as "-2".
     *
     * Only one digit: "model-29" and "kids-11-12" are names.
     */
    public static function withoutCopyNumber(string $slug): string
    {
        return self::withoutSize((string) preg_replace('/-[1-9]$/', '', $slug));
    }

    /** Picture sizes only: 10x42 is a pair of binoculars. */
    private static function withoutSize(string $slug): string
    {
        return (string) preg_replace('/(?:-(?:scaled|\d{3,4}x\d{2,4}))+$/', '', $slug);
    }
}
