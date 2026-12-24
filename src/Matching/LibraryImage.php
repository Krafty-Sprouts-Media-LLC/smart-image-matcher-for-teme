<?php

/**
 * A picture in the site's library, as the matching rules see it.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class LibraryImage
{
    public function __construct(
        public string $id,
        public string $filename,
        public string $title = '',
        public string $alt = '',
    ) {}
}
