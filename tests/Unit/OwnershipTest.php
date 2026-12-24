<?php

/**
 * Whether a picture is another article's.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\Article;
use KraftySprouts\SmartImageMatcher\Matching\LibraryImage;
use KraftySprouts\SmartImageMatcher\Matching\Ownership;
use KraftySprouts\SmartImageMatcher\Matching\Rules;
use KraftySprouts\SmartImageMatcher\Matching\SlugMatcher;

/** @param  list<Article>  $others */
function anothers(array $others, ?Article $article = null, bool $featuredOnly = false, Rules $rules = new Rules): bool
{
    return (new Ownership(new SlugMatcher, $rules))->isAnothers(
        new LibraryImage('p1', 'deer-season-in-ohio.jpg'),
        $article ?? new Article('a1', 'best-deer-stands', 'Best Deer Stands'),
        $others,
        $featuredOnly,
    );
}

it('belongs to the article that has it as featured image', function (): void {
    expect(anothers([new Article('a2', 'deer-rifles', '', featuredImageId: 'p1')]))->toBeTrue();
});

it('belongs to the article it is named for, except when only featured images count', function (): void {
    $others = [new Article('a2', 'deer-season-in-ohio-rules', '')];

    expect(anothers($others))->toBeTrue()->and(anothers($others, featuredOnly: true))->toBeFalse();
});

it('is not another’s when the article is the same one', function (): void {
    expect(anothers([new Article('a1', 'deer-season-in-ohio', '', featuredImageId: 'p1')]))->toBeFalse();
});

it('is shared by the same article in another year', function (): void {
    $lastYear = new Article('a2', 'deer-season-in-ohio-2025-26', '', featuredImageId: 'p1');

    expect(anothers([$lastYear], new Article('a1', 'deer-season-in-ohio-2026-27', '')))->toBeFalse();
});

it('is shared by the versions of an article in other languages', function (): void {
    $original = new Article('a2', 'deer-rifles', '', featuredImageId: 'p1');

    expect(anothers([$original], new Article('a1', 'fusils-de-chasse', '', 'fr', translationIds: ['a2'])))->toBeFalse();
});

it('belongs to nobody when it is a placeholder', function (): void {
    $others = [new Article('a2', 'deer-rifles', '', featuredImageId: 'p1')];

    expect(anothers($others, featuredOnly: true, rules: new Rules(placeholderIds: ['p1'])))->toBeFalse();
});

it('belongs to nobody when no article is near', function (): void {
    expect(anothers([]))->toBeFalse();
});

it('is this article’s when the file has its exact name', function (): void {
    $others = [new Article('a2', 'deer-season', '')];

    expect(anothers($others, new Article('a1', 'deer-season-in-ohio', '')))->toBeFalse()
        ->and(anothers($others))->toBeTrue();
});
