<?php

/**
 * Compares an article's address with a picture's filename.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class SlugMatcher
{
    private const array STOP_WORDS = [
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'can', 'do', 'does',
        'every', 'for', 'from', 'had', 'has', 'have', 'how', 'in', 'is', 'it',
        'know', 'may', 'must', 'of', 'on', 'or', 'should', 'that', 'the',
        'these', 'this', 'those', 'to', 'was', 'what', 'when', 'where', 'who',
        'why', 'will', 'with', 'would', 'you', 'your',
    ];

    public function score(string $articleSlug, string $filename): SlugScore
    {
        $article = FileName::address($articleSlug);
        $image = FileName::slug($filename);

        // Numbers alone name nothing.
        if (preg_match('/\p{L}/u', $article) !== 1 || preg_match('/\p{L}/u', $image) !== 1) {
            return new SlugScore(0, SlugMethod::None);
        }

        if ($article === $image) {
            return new SlugScore(100, SlugMethod::Exact);
        }

        $endsInNumber = preg_match('/-\d+$/', $image) === 1;
        $article = FileName::withoutYears($article);
        $image = FileName::withoutYears($image);

        if ($article === $image) {
            return new SlugScore(100, SlugMethod::Exact);
        }

        // An article that ends in a number may differ from its neighbours only by it.
        if (preg_match('/-\d+$/', $article) !== 1 && $article === FileName::withoutYears(FileName::withoutCopyNumber($image))) {
            return new SlugScore(100, SlugMethod::Copy);
        }

        return $this->compareWords($article, $image, $endsInNumber);
    }

    private function compareWords(string $article, string $image, bool $imageEndsInNumber): SlugScore
    {
        $articleTerms = $this->terms($article);
        $imageTerms = $this->terms($image);
        $both = array_intersect($imageTerms, $articleTerms);
        $shared = count($both);

        if ($shared < 2 || preg_match('/\p{L}/u', implode('', $both)) !== 1) {
            return new SlugScore(0, SlugMethod::None);
        }

        if (str_starts_with($article, $image.'-')) {
            // "kids-8" isn't the start of "kids-8-10", nor "under-2000" of "under-500".
            $numbersMeet = $imageEndsInNumber && preg_match('/^\d/', substr($article, strlen($image) + 1)) === 1;

            return $numbersMeet ? new SlugScore(88, SlugMethod::HeldTerms) : new SlugScore(96, SlugMethod::Prefix);
        }

        if (str_starts_with($image, $article.'-')) {
            return new SlugScore(88, SlugMethod::ReversePrefix);
        }

        $ofImage = $shared / count($imageTerms);
        $ofArticle = $shared / count($articleTerms);
        $score = (int) round(min(92, $ofImage * 82 + $ofArticle * 12));

        if ($ofImage < 0.6) {
            $score = min($score, 74);
        }

        $bothDiffer = $shared < count($imageTerms) && $shared < count($articleTerms);

        return new SlugScore($score, $bothDiffer ? SlugMethod::HeldTerms : SlugMethod::Overlap);
    }

    /** @return list<string> */
    private function terms(string $slug): array
    {
        $words = array_filter(
            explode('-', $slug),
            static fn (string $word): bool => mb_strlen($word) > 1 && ! in_array($word, self::STOP_WORDS, true),
        );

        return array_values(array_unique($words));
    }
}
