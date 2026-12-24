<?php

/**
 * The site's choices for matching, with the defaults the plugin starts from.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

use InvalidArgumentException;

final readonly class Rules
{
    /** The US states and DC. */
    public const array US_PLACES = [
        'district of columbia',
        'north carolina',
        'south carolina',
        'north dakota',
        'south dakota',
        'west virginia',
        'new hampshire',
        'new jersey',
        'new mexico',
        'new york',
        'rhode island',
        'alabama',
        'alaska',
        'arizona',
        'arkansas',
        'california',
        'colorado',
        'connecticut',
        'delaware',
        'florida',
        'georgia',
        'hawaii',
        'idaho',
        'illinois',
        'indiana',
        'iowa',
        'kansas',
        'kentucky',
        'louisiana',
        'maine',
        'maryland',
        'massachusetts',
        'michigan',
        'minnesota',
        'mississippi',
        'missouri',
        'montana',
        'nebraska',
        'nevada',
        'ohio',
        'oklahoma',
        'oregon',
        'pennsylvania',
        'tennessee',
        'texas',
        'utah',
        'vermont',
        'virginia',
        'washington',
        'wisconsin',
        'wyoming',
    ];

    /** Words too common in guides to show that two things share a topic, as word stems. */
    public const array GENERIC_WORDS = ['law', 'rule', 'requirement', 'regulation', 'legal', 'state'];

    /**
     * @param  int  $insertAt  a match with this score or more goes in by itself
     * @param  int  $reviewAt  a match with this score or more waits for a person
     * @param  int  $overlap  how much of a smaller heading, in percent, may repeat the main one above
     * @param  list<string>  $shortWords  words of one or two letters that matter, such as the Io moth
     * @param  list<string>  $genericWords
     * @param  list<string>  $places  lower-case names
     * @param  list<string>  $neverUse  filenames
     * @param  list<string>  $placeholderIds  pictures used site-wide, which belong to no article
     */
    public function __construct(
        public int $insertAt = 90,
        public int $reviewAt = 70,
        public HeadingChoice $headings = HeadingChoice::Smart,
        public int $overlap = 70,
        public array $shortWords = ['io'],
        public array $genericWords = self::GENERIC_WORDS,
        public array $places = self::US_PLACES,
        public array $neverUse = [],
        public array $placeholderIds = [],
    ) {
        if ($reviewAt > $insertAt) {
            throw new InvalidArgumentException('The score to review can’t be above the score to insert.');
        }
    }

    /** Whether a filename, or the one it is a copy of, is on the list never to use. */
    public function bans(LibraryImage $image): bool
    {
        $slug = FileName::slug($image->filename);

        return array_intersect([$slug, FileName::withoutCopyNumber($slug)], array_map(FileName::slug(...), $this->neverUse)) !== [];
    }
}
