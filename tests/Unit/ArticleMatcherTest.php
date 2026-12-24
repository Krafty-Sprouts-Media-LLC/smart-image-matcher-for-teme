<?php

/**
 * Which pictures a whole article gets.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\Article;
use KraftySprouts\SmartImageMatcher\Matching\ArticleBody;
use KraftySprouts\SmartImageMatcher\Matching\ArticleMatcher;
use KraftySprouts\SmartImageMatcher\Matching\Fill;
use KraftySprouts\SmartImageMatcher\Matching\Outcome;
use KraftySprouts\SmartImageMatcher\Matching\Pick;
use KraftySprouts\SmartImageMatcher\Matching\Rules;
use KraftySprouts\SmartImageMatcher\Tests\Support\Doc;
use KraftySprouts\SmartImageMatcher\Tests\Support\FakeLibrary;

/**
 * Each pick as [outcome, picture ID].
 *
 * @param  array<string, string>  $images
 * @param  list<Article>  $others
 * @param  array<string, list<string>>  $refused
 *
 * @return list<array{Outcome, string|null}>
 */
function picks(
    array $images,
    Article $article,
    ArticleBody $body = new ArticleBody([]),
    Fill $fill = Fill::Both,
    bool $replace = false,
    array $refused = [],
    array $others = [],
    Rules $rules = new Rules,
): array {
    $found = (new ArticleMatcher($rules, new FakeLibrary($images, $others)))->match($article, $body, $fill, $replace, $refused);

    return array_map(fn (Pick $pick): array => [$pick->outcome, $pick->image?->id], $found);
}

function deerArticle(?string $featured = null): Article
{
    return new Article('a1', 'deer-season-in-ohio-2026-27', 'Deer Season in Ohio 2026-27', featuredImageId: $featured);
}

/** An article whose address matches none of the pictures, so only its headings do. */
function plainArticle(string $language = 'en', string $title = 'Wildlife'): Article
{
    return new Article('a1', 'wildlife', $title, $language);
}

it('sets the picture named for the article as its featured image', function (): void {
    expect(picks(['p1' => 'deer-season-in-ohio.jpg'], deerArticle()))->toBe([[Outcome::Insert, 'p1']]);
});

it('leaves a featured image alone unless told to replace it', function (): void {
    $images = ['p1' => 'deer-season-in-ohio.jpg'];

    expect(picks($images, deerArticle('old')))->toBe([])
        ->and(picks($images, deerArticle('old'), replace: true))->toBe([[Outcome::Insert, 'p1']])
        ->and(picks($images, deerArticle('p1'), replace: true))->toBe([]);
});

it('treats a placeholder as no featured image, and never picks one', function (): void {
    $rules = new Rules(placeholderIds: ['blank']);

    expect(picks(['p1' => 'deer-season-in-ohio.jpg'], deerArticle('blank'), rules: $rules))->toBe([[Outcome::Insert, 'p1']])
        ->and(picks(['blank' => 'deer-season-in-ohio.jpg'], deerArticle(), rules: $rules))->toBe([[Outcome::Nothing, null]]);
});

it('takes the longer of two filenames that start the address', function (): void {
    $article = new Article('a1', 'grizzly-bear-diet-in-montana', 'Grizzly Bear Diet in Montana');

    expect(picks(['p1' => 'grizzly-bear.jpg', 'p2' => 'grizzly-bear-diet.jpg'], $article))->toBe([[Outcome::Insert, 'p2']]);
});

it('gives way to the next best when a featured image was refused', function (): void {
    $refused = ['featured' => ['p1']];

    expect(picks(['p1' => 'deer-season-in-ohio.jpg', 'p2' => 'deer-season.jpg'], deerArticle(), refused: $refused))->toBe([[Outcome::Insert, 'p2']])
        ->and(picks(['p1' => 'deer-season-in-ohio.jpg'], deerArticle(), refused: $refused))->toBe([[Outcome::Nothing, null]]);
});

it('never uses a filename on the list, or a copy of it', function (): void {
    $rules = new Rules(neverUse: ['Deer-Season-in-Ohio.jpg']);
    $body = Doc::body(Doc::heading('Deer Season'));

    expect(picks(['p1' => 'deer-season-in-ohio.jpg', 'p2' => 'deer-season-in-ohio-2.jpg'], deerArticle(), $body, rules: $rules))
        ->toBe([[Outcome::Nothing, null], [Outcome::Nothing, null]]);
});

it('uses a picture once in an article', function (): void {
    $body = Doc::body(Doc::heading('Red Fox'), Doc::heading('Red Fox Den'));

    expect(picks(['p1' => 'red-fox-den.jpg'], plainArticle(), $body, Fill::Headings))
        ->toBe([[Outcome::Insert, 'p1'], [Outcome::Nothing, null]]);
});

it('keeps the featured image out of the body', function (): void {
    $images = ['p1' => 'deer-season-in-ohio.jpg'];
    $body = Doc::body(Doc::heading('Deer Season'));

    expect(picks($images, deerArticle('p1'), $body))->toBe([[Outcome::Nothing, null]])
        ->and(picks($images, deerArticle(), $body))->toBe([[Outcome::Insert, 'p1'], [Outcome::Nothing, null]])
        ->and(picks($images, deerArticle(), $body, Fill::Headings))->toBe([[Outcome::Nothing, null]]);
});

it('never repeats a picture already in the body', function (): void {
    $body = Doc::body(Doc::heading('Red Fox'), Doc::paragraph('Words.'), Doc::picture('p1'));

    expect(picks(['p1' => 'red-fox.jpg'], plainArticle(), $body, Fill::Headings))->toBe([[Outcome::Nothing, null]]);
});

it('leaves a heading that has a picture', function (): void {
    $body = Doc::body(Doc::heading('Red Fox'), Doc::picture('other'));

    expect(picks(['p1' => 'red-fox.jpg'], plainArticle(), $body, Fill::Headings))->toBe([]);
});

it('passes over another article’s picture for the next best', function (): void {
    $others = [new Article('a2', 'foxes', 'Foxes', featuredImageId: 'p1')];
    $body = Doc::body(Doc::heading('Red Fox Den'));

    expect(picks(['p1' => 'red-fox-den.jpg', 'p2' => 'my-den-of-red-fox.jpg'], plainArticle(), $body, Fill::Headings, others: $others))
        ->toBe([[Outcome::Insert, 'p2']]);
});

it('stops after five pictures that are other articles’', function (): void {
    $images = [];
    $others = [];

    foreach (range(1, 6) as $number) {
        $images["p{$number}"] = "red-fox-den-{$number}00.jpg";
        $others[] = new Article("o{$number}", "story-{$number}", '', featuredImageId: $number < 6 ? "p{$number}" : null);
    }

    expect(picks($images, plainArticle(), Doc::body(Doc::heading('Red Fox Den')), Fill::Headings, others: $others))
        ->toBe([[Outcome::Nothing, null]]);
});

it('never puts one state’s picture in another’s article', function (): void {
    $body = Doc::body(Doc::heading('Hunting Licenses'));

    expect(picks(['p1' => 'hunting-licenses-in-texas.jpg'], plainArticle(title: 'Hunting in Ohio'), $body, Fill::Headings))
        ->toBe([[Outcome::Nothing, null]]);
});

it('matches headings only in English', function (string $language, array $expected): void {
    $body = Doc::body(Doc::heading('Red Fox'));

    expect(picks(['p1' => 'red-fox.jpg'], plainArticle($language), $body))->toBe($expected);
})->with([
    ['en-GB', [[Outcome::Nothing, null], [Outcome::Insert, 'p1']]],
    ['fr', [[Outcome::Nothing, null]]],
]);

it('remembers a refusal for its own heading only', function (): void {
    $body = Doc::body(Doc::heading('Red Fox'), Doc::heading('Red Fox Den'));
    $refused = [$body->headings()[0]->key() => ['p1']];

    expect(picks(['p1' => 'red-fox-den.jpg'], plainArticle(), $body, Fill::Headings, refused: $refused))
        ->toBe([[Outcome::Nothing, null], [Outcome::Insert, 'p1']]);
});

it('fills only the featured image when asked', function (): void {
    $body = Doc::body(Doc::heading('Red Fox'));

    expect(picks(['p1' => 'red-fox.jpg'], plainArticle(), $body, Fill::Featured))->toBe([[Outcome::Nothing, null]]);
});

it('says what a pick is for, its score and the words it shares', function (): void {
    $body = Doc::body(Doc::heading('Red Fox Den'));
    [$pick] = (new ArticleMatcher(new Rules, new FakeLibrary(['p1' => 'red-fox-den.jpg'])))->match(plainArticle(), $body, Fill::Headings);

    expect($pick->slot)->toBe($body->headings()[0]->key())
        ->and($pick->score)->toBe(100)
        ->and($pick->shared)->toBe(['red', 'fox', 'den']);
});

it('asks before giving an article the picture named exactly for another', function (): void {
    $article = new Article('a1', 'red-fox-den-facts', 'Red Fox Den Facts');
    $others = [new Article('a2', 'red-fox', 'Red Fox')];

    expect(picks(['p1' => 'red-fox.jpg'], $article, others: $others))->toBe([[Outcome::Review, 'p1']])
        ->and(picks(['p1' => 'red-fox.jpg'], $article))->toBe([[Outcome::Insert, 'p1']])
        ->and(picks(['p1' => 'red-fox.jpg'], $others[0], others: [$article]))->toBe([[Outcome::Insert, 'p1']]);
});

it('doesn’t trust a heading of one word, or of common ones, on its own', function (string $title, string $heading, string $file, array $expected): void {
    expect(picks(['p1' => $file], plainArticle(title: $title), Doc::body(Doc::heading($heading)), Fill::Headings))->toBe([$expected]);
})->with([
    'another animal’s diet' => ['Red Fox Facts', 'Diet', 'grizzly-bear-diet.jpg', [Outcome::Review, 'p1']],
    'this animal’s diet' => ['Red Fox Facts', 'Diet', 'red-fox-diet.jpg', [Outcome::Insert, 'p1']],
    'a title with the same word' => ['Red Fox Diet Facts', 'Diet', 'grizzly-bear-diet.jpg', [Outcome::Review, 'p1']],
    'an animal in a list' => ['Animals of Ohio', '12. Raccoon', 'raccoon-scaled.jpg', [Outcome::Insert, 'p1']],
    'laws on something else' => ['Owning a Raccoon in Ohio', 'Laws', 'ohio-knife-laws.jpg', [Outcome::Nothing, null]],
    'laws on this' => ['Owning a Raccoon in Ohio', 'Laws', 'ohio-raccoon-laws.jpg', [Outcome::Insert, 'p1']],
    'a state and something else' => ['Best States for Raccoons', 'Texas', 'texas-knife-shop.jpg', [Outcome::Nothing, null]],
    'a state' => ['Best States for Raccoons', 'Texas', 'texas.jpg', [Outcome::Insert, 'p1']],
    'a camera number' => ['Pistols', '1911', 'IMG_1911.jpg', [Outcome::Review, 'p1']],
]);

it('knows the article’s place from its address', function (): void {
    $article = new Article('a1', 'deer-season-in-ohio', 'Deer Season 2026-27');

    expect(picks(['p1' => 'texas-deer-season.jpg'], $article, Doc::body(Doc::heading('Deer Season')), Fill::Headings))
        ->toBe([[Outcome::Nothing, null]]);
});

it('knows a resized copy is the same picture', function (): void {
    $images = ['p1' => 'red-fox-den.jpg', 'p2' => 'red-fox-den-scaled.jpg'];
    $body = Doc::body(Doc::heading('Red Fox Den'));
    $refused = [$body->headings()[0]->key() => ['p1']];

    expect(picks($images, plainArticle(), $body, Fill::Headings, refused: $refused))->toBe([[Outcome::Nothing, null]]);
});

it('takes the picture with the fewest other words when scores are equal', function (): void {
    $images = ['p1' => 'red-fox-running-from-hunters.jpg', 'p2' => 'red-fox.jpg'];

    expect(picks($images, plainArticle(), Doc::body(Doc::heading('Red Fox')), Fill::Headings))->toBe([[Outcome::Insert, 'p2']]);
});

it('finds the other spelling in the library', function (): void {
    expect(picks(['p1' => 'grey-colours.jpg'], plainArticle(), Doc::body(Doc::heading('Gray Colors')), Fill::Headings))
        ->toBe([[Outcome::Insert, 'p1']]);
});
