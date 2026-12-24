<?php

/**
 * Tells whether a picture is another article's, so it is never used in this one.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class Ownership
{
    public function __construct(private SlugMatcher $slugs, private Rules $rules) {}

    /**
     * @param  list<Article>  $others  articles that may own it; the article itself may be among them
     * @param  bool  $featuredOnly  count only articles that have it as their featured image
     */
    public function isAnothers(LibraryImage $image, Article $article, array $others, bool $featuredOnly = false): bool
    {
        if (in_array($image->id, $this->rules->placeholderIds, true)) {
            return false;
        }

        // A file with this article's exact name is its own, whatever else the name starts.
        $byFeaturedOnly = $featuredOnly || $this->isNamedExactly($image, $article);

        return array_any($others, fn (Article $other): bool => ! $this->isSameArticle($article, $other)
            && ($other->featuredImageId === $image->id
                || (! $byFeaturedOnly && $this->slugs->score($other->slug, $image->filename)->method->namesTheArticle())));
    }

    /**
     * Whether the file has the exact name of another article.
     *
     * @param  list<Article>  $others
     */
    public function hasAnothersName(LibraryImage $image, Article $article, array $others): bool
    {
        return array_any($others, fn (Article $other): bool => ! $this->isSameArticle($article, $other) && $this->isNamedExactly($image, $other));
    }

    private function isNamedExactly(LibraryImage $image, Article $article): bool
    {
        return $this->slugs->score($article->slug, $image->filename)->method === SlugMethod::Exact;
    }

    /** The article itself, its versions in other languages, and the same article in another year. */
    private function isSameArticle(Article $article, Article $other): bool
    {
        $series = FileName::withoutYears(FileName::address($article->slug));

        return $article->id === $other->id
            || in_array($other->id, $article->translationIds, true)
            || in_array($article->id, $other->translationIds, true)
            || ($series !== '' && $series === FileName::withoutYears(FileName::address($other->slug)));
    }
}
