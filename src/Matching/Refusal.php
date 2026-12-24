<?php

/**
 * Why a picture must not go under a heading.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

enum Refusal
{
    /** It names a place the article isn't about. */
    case AnotherPlace;

    /** It shares only a place, or words nearly every article has. */
    case NoSharedTopic;
}
