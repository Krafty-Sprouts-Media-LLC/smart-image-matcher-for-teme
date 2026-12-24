<?php

/**
 * An article's address against a picture's filename.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\SlugMatcher;
use KraftySprouts\SmartImageMatcher\Matching\SlugMethod;

it('scores a filename against an article', function (string $article, string $file, int $score, SlugMethod $method): void {
    $found = (new SlugMatcher)->score($article, $file);

    expect($found->score)->toBe($score)->and($found->method)->toBe($method);
})->with([
    'the same name' => ['fly-fishing-in-ohio', 'Fly-Fishing-in-Ohio.jpg', 100, SlugMethod::Exact],
    'a second copy' => ['fly-fishing-in-ohio', 'fly-fishing-in-ohio-2.jpg', 100, SlugMethod::Copy],
    'a scaled copy' => ['fly-fishing-in-ohio', 'fly-fishing-in-ohio-scaled-1.jpg', 100, SlugMethod::Copy],
    'another season' => ['deer-season-in-kentucky-2026-27', 'deer-season-in-kentucky-2025-26.jpg', 100, SlugMethod::Exact],
    'a copy of a season' => ['deer-season-in-kentucky-2026-27', 'deer-season-in-kentucky-25-26-1.jpg', 100, SlugMethod::Copy],
    'the start of the address' => ['american-goldfinch-winter-diet', 'american-goldfinch.jpg', 96, SlugMethod::Prefix],
    'more than the address' => ['american-goldfinch', 'american-goldfinch-perched.jpg', 88, SlugMethod::ReversePrefix],
    'one word differs' => ['bass-fishing-regulations-in-rhode-island', 'bass-fishing-season-in-rhode-island.jpg', 75, SlugMethod::HeldTerms],
    'one word only' => ['fox-hunting-in-ohio', 'fox.jpg', 0, SlugMethod::None],
    'a camera name' => ['best-dog-food', 'IMG_2231.jpg', 0, SlugMethod::None],
    'the same name in Hindi' => ['भालू-और-लोमड़ी', 'भालू-और-लोमड़ी.jpg', 100, SlugMethod::Exact],
    'another name in Hindi' => ['भालू-2026-27', 'लोमड़ी-2026-27.jpg', 0, SlugMethod::None],
    'only numbers' => ['10-20', '10-20.jpg', 0, SlugMethod::None],
    'an accent' => ['foret-noire-en-hiver', 'Forêt-Noire.jpg', 96, SlugMethod::Prefix],
    'an empty address' => ['', 'fox-den.jpg', 0, SlugMethod::None],
]);

it('keeps numbers that are part of the name', function (string $article, string $file): void {
    expect((new SlugMatcher)->score($article, $file)->method->isSure())->toBeFalse();
})->with([
    'another age range' => ['gifts-for-kids-8-10', 'gifts-for-kids-11-12.jpg'],
    'a range for a plain article' => ['gifts-for-kids', 'gifts-for-kids-11-12.jpg'],
    'an age range before other words' => ['gifts-for-kids-8-10-years-old', 'gifts-for-kids-11.jpg'],
    'a range that starts the same' => ['gifts-for-kids-8-10-years-old', 'gifts-for-kids-8-12.jpg'],
    'half a range' => ['gifts-for-kids-8-10', 'gifts-for-kids-8.jpg'],
    'a model before other words' => ['smith-wesson-model-29-review', 'smith-wesson-model-10.jpg'],
    'a zone' => ['texas-deer-season-zone-1-map', 'texas-deer-season-zone-2.jpg'],
    'a model for a plain article' => ['smith-wesson-model', 'smith-wesson-model-29.jpg'],
    'antler points' => ['how-to-score-an-elk-6x6', 'how-to-score-an-elk-5x5.jpg'],
    'a size in feet' => ['best-deer-blinds-4x6', 'best-deer-blinds-5x5.jpg'],
    'a price that looks like a year' => ['best-scopes-under-500', 'best-scopes-under-2000.jpg'],
    'another model' => ['best-1911-pistols', 'best-pistols.jpg'],
]);

it('still knows its own number', function (): void {
    expect((new SlugMatcher)->score('gifts-for-kids-11-12', 'gifts-for-kids-11-12.jpg')->score)->toBe(100);
});
