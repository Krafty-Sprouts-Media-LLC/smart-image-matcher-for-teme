<?php

/**
 * A library that answers as the contract says, from a list of filenames.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Tests\Support;

use KraftySprouts\SmartImageMatcher\Library\Candidates;
use KraftySprouts\SmartImageMatcher\Matching\Article;
use KraftySprouts\SmartImageMatcher\Matching\FileName;
use KraftySprouts\SmartImageMatcher\Matching\LibraryImage;
use KraftySprouts\SmartImageMatcher\Matching\Words;

final readonly class FakeLibrary implements Candidates
{
    /**
     * @param  array<string, string>  $images  filenames by ID
     * @param  list<Article>  $articles
     */
    public function __construct(private array $images, private array $articles = []) {}

    public function forSlug(string $slug, int $limit): array
    {
        return array_slice($this->all(), 0, $limit);
    }

    public function forWords(array $terms, int $limit): array
    {
        $words = new Words;
        $shares = static fn (LibraryImage $image): bool => array_intersect($terms, $words->terms(FileName::slug($image->filename))) !== [];

        return array_slice(array_values(array_filter($this->all(), $shares)), 0, $limit);
    }

    public function articlesFor(LibraryImage $image): array
    {
        return $this->articles;
    }

    /** @return list<LibraryImage> */
    private function all(): array
    {
        return array_map(
            fn (string $id, string $filename): LibraryImage => new LibraryImage($id, $filename),
            array_keys($this->images),
            array_values($this->images),
        );
    }
}
