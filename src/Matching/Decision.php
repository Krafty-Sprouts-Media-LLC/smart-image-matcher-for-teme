<?php

/**
 * Decides from a score whether a picture goes in, waits, or is dropped.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class Decision
{
    public function __construct(private Rules $rules) {}

    /** Only a file named for the article goes in by itself. */
    public function featured(SlugScore $score): Outcome
    {
        return $this->unlessUnsure($this->heading($score->score), $score->method->isSure());
    }

    public function heading(int $score): Outcome
    {
        return match (true) {
            $score >= $this->rules->insertAt => Outcome::Insert,
            $score >= $this->rules->reviewAt => Outcome::Review,
            default => Outcome::Nothing,
        };
    }

    /** AI's choice of a featured image always waits for a person. */
    public function aiFeatured(int $aiScore): Outcome
    {
        return $this->unlessUnsure($this->heading($aiScore), false);
    }

    /** AI's choice for a heading goes in only when the words agree. */
    public function aiHeading(int $aiScore, int $wordScore): Outcome
    {
        return $this->unlessUnsure($this->heading($aiScore), $wordScore >= $this->rules->reviewAt);
    }

    private function unlessUnsure(Outcome $outcome, bool $sure): Outcome
    {
        return $outcome === Outcome::Insert && ! $sure ? Outcome::Review : $outcome;
    }
}
