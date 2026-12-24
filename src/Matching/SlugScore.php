<?php

/**
 * How well a filename fits an article's address, out of 100.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class SlugScore
{
    public function __construct(
        public int $score,
        public SlugMethod $method,
    ) {}
}
