<?php

/**
 * Makes text of any script comparable.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class PlainText
{
    /** Lower case, with accents and curly punctuation as plain Latin. Other scripts keep their letters. */
    public static function of(string $text): string
    {
        if (preg_match('/[\x80-\xFF]/', $text) !== 1) {
            return strtolower($text);
        }

        $text = mb_scrub($text, 'UTF-8');
        $plain = transliterator_transliterate('NFC; Latin-ASCII; Lower()', $text);

        return is_string($plain) ? $plain : mb_strtolower($text);
    }
}
