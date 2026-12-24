<?php

/**
 * Finds the picture named after an article, when there is exactly that.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class NamedPicture
{
    private SlugMatcher $slugs;

    private Ownership $ownership;

    public function __construct(private Rules $rules)
    {
        $this->slugs = new SlugMatcher;
        $this->ownership = new Ownership($this->slugs, $rules);
    }

    /**
     * @param  list<LibraryImage>  $images
     * @param  list<string>  $inBody  pictures the article shows already
     * @param  callable(LibraryImage): list<Article>  $articlesFor  articles that may own a picture
     */
    public function for(Article $article, array $images, array $inBody, callable $articlesFor): ?LibraryImage
    {
        $second = null;

        foreach ($images as $image) {
            $method = $this->slugs->score($article->slug, $image->filename)->method;

            if (! in_array($method, [SlugMethod::Exact, SlugMethod::Copy], true) || in_array($image->id, $inBody, true) || $this->rules->bans($image)) {
                continue;
            }

            $others = $articlesFor($image);

            if ($this->ownership->isAnothers($image, $article, $others, true)) {
                continue;
            }

            if ($method === SlugMethod::Exact) {
                return $image;
            }

            if ($second === null && ! $this->ownership->hasAnothersName($image, $article, $others)) {
                $second = $image;
            }
        }

        return $second;
    }
}
