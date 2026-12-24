<?php

/**
 * Which parts of an article a run fills.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

enum Fill: string
{
    case Both = 'both';
    case Featured = 'featured';
    case Headings = 'headings';
}
