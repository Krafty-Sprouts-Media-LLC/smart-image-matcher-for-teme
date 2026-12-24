<?php

/**
 * A heading in an article.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class Heading
{
    /**
     * @param  int  $occurrence  counted from 0 among headings of the same level and text
     * @param  bool  $hasPicture  whether a picture or gallery comes directly after it
     */
    public function __construct(
        public int $level,
        public string $text,
        public int $occurrence,
        public bool $hasPicture,
    ) {}

    /** What it is about: its text without a list number, as in "12. Red Fox". */
    public function subject(): string
    {
        return (string) preg_replace('/^#?\d{1,3}[.):]\s+/', '', $this->text);
    }

    /** Names this heading for as long as its text stays, wherever it moves. */
    public function key(): string
    {
        return sha1($this->level.':'.mb_strtolower($this->text).':'.$this->occurrence);
    }
}
