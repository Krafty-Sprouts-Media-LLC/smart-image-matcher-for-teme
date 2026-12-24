<?php

/**
 * Which of an article's headings get pictures.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

enum HeadingChoice: string
{
    /** Main headings, and smaller ones that don't repeat the main one above. */
    case Smart = 'smart';

    case MainOnly = 'main';

    case All = 'all';
}
