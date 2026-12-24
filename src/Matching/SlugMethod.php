<?php

/**
 * How a filename and an article's address were found to match.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

enum SlugMethod
{
    case Exact;

    /** The same but for the number of a second copy. */
    case Copy;

    /** The filename is the start of the address. */
    case Prefix;

    /** The address is the start of the filename. */
    case ReversePrefix;

    case Overlap;

    /** Words are shared, but each side has some the other lacks. */
    case HeldTerms;

    case None;

    /** Sure enough to put the picture in without asking. */
    public function isSure(): bool
    {
        return in_array($this, [self::Exact, self::Copy, self::Prefix], true);
    }

    /** The file was named for this article. */
    public function namesTheArticle(): bool
    {
        return $this->isSure() || $this === self::ReversePrefix;
    }
}
