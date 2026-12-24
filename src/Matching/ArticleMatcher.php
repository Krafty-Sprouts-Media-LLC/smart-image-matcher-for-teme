<?php

/**
 * Chooses the pictures for one article. It changes nothing: it says what should happen.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

use KraftySprouts\SmartImageMatcher\Library\Candidates;

final readonly class ArticleMatcher
{
    /** How many pictures of other articles are passed over before giving up. */
    private const int TRIES = 5;

    /** How many pictures to compare for each place, besides those left out. */
    private const int CANDIDATES = 200;

    private Words $words;

    private SlugMatcher $slugs;

    private HeadingScorer $scorer;

    private RelevanceGuard $guard;

    private Ownership $ownership;

    private Decision $decision;

    public function __construct(private Rules $rules, private Candidates $library)
    {
        $this->words = new Words($rules->shortWords);
        $this->slugs = new SlugMatcher;
        $this->scorer = new HeadingScorer($this->words);
        $this->guard = new RelevanceGuard($rules, $this->words);
        $this->ownership = new Ownership($this->slugs, $rules);
        $this->decision = new Decision($rules);
    }

    /**
     * @param  array<string, list<string>>  $refused  picture IDs a person refused, by slot
     *
     * @return list<Pick>
     */
    public function match(Article $article, ArticleBody $body, Fill $fill = Fill::Both, bool $replaceFeatured = false, array $refused = []): array
    {
        $hasFeatured = $article->featuredImageId !== null && ! in_array($article->featuredImageId, $this->rules->placeholderIds, true);
        $wantsFeatured = ! $hasFeatured || ($replaceFeatured && $fill !== Fill::Headings);
        $featured = $wantsFeatured ? $this->featured($article, $refused[Pick::FEATURED] ?? []) : null;
        $picks = [];

        if ($featured !== null && $fill !== Fill::Headings && ($featured->image === null || $featured->image->id !== $article->featuredImageId)) {
            $picks[] = $featured;
        }

        if ($fill === Fill::Featured || ! $this->isEnglish($article)) {
            return $picks;
        }

        // The featured match stays out of the body, even when this run doesn't set it.
        $used = [...$body->pictureIds(), (string) $article->featuredImageId, (string) $featured?->image?->id];

        foreach ($body->headingsToMatch($this->rules, $this->words) as $heading) {
            if ($heading->hasPicture) {
                continue;
            }

            $pick = $this->heading($article, $heading, [...$used, ...($refused[$heading->key()] ?? [])]);
            $used[] = (string) $pick->image?->id;
            $picks[] = $pick;
        }

        return $picks;
    }

    /** @param  list<string>  $refused */
    private function featured(Article $article, array $refused): Pick
    {
        $scores = [];
        $images = [];

        foreach ($this->usable($this->library->forSlug($article->slug, self::CANDIDATES + count($refused)), $refused) as $image) {
            $images[$image->id] = $image;
            $scores[$image->id] = $this->slugs->score($article->slug, $image->filename);
        }

        // The longer of two equal filenames says more about the article.
        uasort($images, fn (LibraryImage $one, LibraryImage $other): int => [$scores[$other->id]->score, strlen(FileName::slug($other->filename))]
            <=> [$scores[$one->id]->score, strlen(FileName::slug($one->filename))]);

        $image = $this->firstFree(array_values($images), $article, true);

        if ($image === null) {
            return new Pick(Pick::FEATURED, Outcome::Nothing);
        }

        $score = $scores[$image->id];
        $outcome = $this->decision->featured($score);

        if ($outcome === Outcome::Insert && $score->method !== SlugMethod::Exact
            && $this->ownership->hasAnothersName($image, $article, $this->library->articlesFor($image))) {
            $outcome = Outcome::Review;
        }

        return $this->pick(Pick::FEATURED, $outcome, $image, $score->score, $article->title);
    }

    /** @param  list<string>  $excluded */
    private function heading(Article $article, Heading $heading, array $excluded): Pick
    {
        $subject = $heading->subject();
        $articleText = $article->title.' '.$article->slug;
        $noTopic = $this->guard->hasNoTopic($subject);
        $found = [];

        foreach ($this->usable($this->library->forWords($this->words->terms($subject), self::CANDIDATES + count($excluded)), $excluded) as $image) {
            $certain = $this->guard->isCertain($subject, $articleText, $image);

            if ($this->guard->refuses($subject, $articleText, $image) !== null || ($noTopic && ! $certain)) {
                continue;
            }

            $score = $this->scorer->score($subject, $image);
            $outcome = $this->decision->heading($score);
            $found[] = [$image, $score, $outcome === Outcome::Insert && ! $certain ? Outcome::Review : $outcome];
        }

        // Of two equal scores, the picture with fewer other words is closer.
        $rank = static fn (array $match): array => [
            $match[2] === Outcome::Insert,
            $match[1],
            -substr_count(FileName::slug($match[0]->filename), '-'),
        ];
        usort($found, static fn (array $one, array $other): int => $rank($other) <=> $rank($one));

        $image = $this->firstFree(array_column($found, 0), $article, false);
        $match = array_find($found, static fn (array $match): bool => $match[0] === $image);

        return $match === null
            ? new Pick($heading->key(), Outcome::Nothing)
            : $this->pick($heading->key(), $match[2], $match[0], $match[1], $subject);
    }

    private function pick(string $slot, Outcome $outcome, LibraryImage $image, int $score, string $about): Pick
    {
        return $outcome === Outcome::Nothing
            ? new Pick($slot, $outcome)
            : new Pick($slot, $outcome, $image, $score, $this->guard->shared($about, $image));
    }

    /**
     * Without the pictures left out here and their resized copies, placeholders,
     * and filenames never to use.
     *
     * @param  list<LibraryImage>  $images
     * @param  list<string>  $excluded
     *
     * @return list<LibraryImage>
     */
    private function usable(array $images, array $excluded): array
    {
        $excluded = [...$excluded, ...$this->rules->placeholderIds];
        $leftOut = [];

        foreach ($images as $image) {
            if (in_array($image->id, $excluded, true)) {
                $leftOut[] = FileName::slug($image->filename);
            }
        }

        return array_values(array_filter(
            $images,
            fn (LibraryImage $image): bool => ! in_array(FileName::slug($image->filename), $leftOut, true) && ! $this->rules->bans($image),
        ));
    }

    /**
     * The first that isn't another article's.
     *
     * @param  list<LibraryImage>  $images  best first
     */
    private function firstFree(array $images, Article $article, bool $featuredOnly): ?LibraryImage
    {
        return array_find(
            array_slice($images, 0, self::TRIES),
            fn (LibraryImage $image): bool => ! $this->ownership->isAnothers($image, $article, $this->library->articlesFor($image), $featuredOnly),
        );
    }

    /** The word rules know only English. */
    private function isEnglish(Article $article): bool
    {
        return strtolower(explode('-', $article->language)[0]) === 'en';
    }
}
