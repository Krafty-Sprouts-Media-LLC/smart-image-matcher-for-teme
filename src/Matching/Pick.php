<?php

/**
 * The best picture found for one place in an article, and what to do with it.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class Pick
{
    public const string FEATURED = 'featured';

    /**
     * @param  string  $slot  Pick::FEATURED, or a heading's key
     * @param  LibraryImage|null  $image  null when nothing fits
     * @param  list<string>  $shared  the topic words the picture shares with the title or heading
     */
    public function __construct(
        public string $slot,
        public Outcome $outcome,
        public ?LibraryImage $image = null,
        public int $score = 0,
        public array $shared = [],
    ) {}
}
