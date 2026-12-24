<?php

/**
 * The pictures and articles the matching rules choose between.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Library;

use KraftySprouts\SmartImageMatcher\Matching\Article;
use KraftySprouts\SmartImageMatcher\Matching\LibraryImage;

/**
 * What the matching rules need from the site's library and articles.
 *
 * Nothing implements this yet: Teme gives a plugin no way to list or search
 * the files already in the library (https://github.com/temecms/teme/issues/1411).
 * When it does, Library\LibraryIndexer fills the plugin's own tables and
 * answers this from them. Don't work around it before then.
 */
interface Candidates
{
    /**
     * Pictures whose filename may fit an article's address, best first: those
     * the address starts with, then those that start with it, then those that
     * share the most words.
     *
     * @param  int  $limit  the most to answer
     *
     * @return list<LibraryImage>
     */
    public function forSlug(string $slug, int $limit): array;

    /**
     * Pictures whose cleaned filename, title or alt text shares a term with
     * these, best first: those that share the most, then the fewest other words.
     *
     * @param  list<string>  $terms  from Words::terms(), which an index must store too
     * @param  int  $limit  the most to answer
     *
     * @return list<LibraryImage>
     */
    public function forWords(array $terms, int $limit): array;

    /**
     * Articles that have this picture as their featured image, or whose address
     * may match its filename. Never one in the trash.
     *
     * @return list<Article>
     */
    public function articlesFor(LibraryImage $image): array;
}
