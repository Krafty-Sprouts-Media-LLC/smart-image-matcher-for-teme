<?php

/**
 * An article, as the matching rules see it.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class Article
{
    /**
     * @param  string  $slug  the last part of its address
     * @param  string  $language  a language tag, such as en-GB
     * @param  list<string>  $translationIds  its versions in other languages
     */
    public function __construct(
        public string $id,
        public string $slug,
        public string $title,
        public string $language = 'en',
        public ?string $featuredImageId = null,
        public array $translationIds = [],
    ) {}
}
