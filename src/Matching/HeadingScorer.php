<?php

/**
 * Scores how well one picture fits a heading, out of 100.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class HeadingScorer
{
    public function __construct(private Words $words) {}

    public function score(string $heading, LibraryImage $image): int
    {
        $keywords = array_values(array_unique($this->words->terms($heading)));

        if ($keywords === []) {
            return 0;
        }

        $filename = $this->words->all(FileName::slug($image->filename));
        $title = $this->words->all($image->title);
        $alt = $this->words->all($image->alt);

        [$inFilename, $filenameScore] = $this->filename($keywords, $filename);
        [$inTitle, $titleScore] = $this->title($keywords, $title, $filename);

        $score = max($filenameScore, $titleScore * 0.9, $this->alt($keywords, $alt) * 0.85);

        if ($inFilename === count($keywords)) {
            $score = $this->inOrder($keywords, $filename) ? 100 : max($score, 95);
        }

        if ($inTitle === count($keywords)) {
            $score = max($score, $this->inOrder($keywords, $title) ? 98 : 92);
            $score += $title !== $filename ? 5 : 0;
        }

        return min((int) round($score), 100);
    }

    /**
     * @param  list<string>  $keywords
     * @param  list<string>  $filename
     *
     * @return array{int, float} how many keywords it has, and its score
     */
    private function filename(array $keywords, array $filename): array
    {
        $found = $this->found($keywords, $filename);

        if ($found > 0 && $this->inOrder($keywords, $filename)) {
            return [$found, 100.0];
        }

        $score = $found / count($keywords) * 100;

        return [$found, $this->forExtraWords($score, count($filename) - count($keywords), 100, 0.95, 0.90, 0.85)];
    }

    /**
     * @param  list<string>  $keywords
     * @param  list<string>  $title
     * @param  list<string>  $filename
     *
     * @return array{int, float} how many keywords it has, and its score
     */
    private function title(array $keywords, array $title, array $filename): array
    {
        $found = $this->found($keywords, $title);

        if ($found === 0) {
            return [0, 0.0];
        }

        $score = $this->inOrder($keywords, $title) ? 90.0 : $found / count($keywords) * 90;
        $score += $title !== $filename ? 10 : 0; // someone wrote it

        return [$found, $this->forExtraWords(min($score, 100), count($title) - count($keywords), 100, 0.90, 0.82, 0.75)];
    }

    /**
     * @param  list<string>  $keywords
     * @param  list<string>  $alt
     */
    private function alt(array $keywords, array $alt): float
    {
        $found = $this->found($keywords, $alt);

        if ($found === 0) {
            return 0.0;
        }

        $score = $this->inOrder($keywords, $alt) ? 85.0 : $found / count($keywords) * 85;

        return $this->forExtraWords($score, count($alt) - count($keywords), 85, 0.90, 0.82, 0.75);
    }

    /** A little more for the same number of words, and less for each word the heading doesn't have. */
    private function forExtraWords(float $score, int $extra, int $most, float $one, float $two, float $more): float
    {
        return match (true) {
            $extra < 0 => $score,
            $extra === 0 => min($score * 1.1, $most),
            $extra === 1 => $score * $one,
            $extra === 2 => $score * $two,
            default => $score * $more,
        };
    }

    /**
     * Whether the keywords stand together, in the heading's order.
     *
     * @param  list<string>  $keywords
     * @param  list<string>  $words
     */
    private function inOrder(array $keywords, array $words): bool
    {
        return str_contains(' '.implode(' ', $words).' ', ' '.implode(' ', $keywords).' ');
    }

    /**
     * How many of the keywords are among the words.
     *
     * @param  list<string>  $keywords
     * @param  list<string>  $words
     */
    private function found(array $keywords, array $words): int
    {
        return count(array_intersect($keywords, $words));
    }
}
