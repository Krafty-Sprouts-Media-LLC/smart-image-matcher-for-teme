<?php

/**
 * What happens to a match.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

enum Outcome
{
    /** Sure: the picture goes in. */
    case Insert;

    /** Unsure: it waits for a person. */
    case Review;

    case Nothing;
}
