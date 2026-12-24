<?php

/**
 * When a match goes in, waits for a person, or is dropped.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\Decision;
use KraftySprouts\SmartImageMatcher\Matching\Outcome;
use KraftySprouts\SmartImageMatcher\Matching\Rules;
use KraftySprouts\SmartImageMatcher\Matching\SlugMethod;
use KraftySprouts\SmartImageMatcher\Matching\SlugScore;

it('puts only sure filename matches in by themselves', function (int $score, SlugMethod $method, Outcome $outcome): void {
    expect((new Decision(new Rules))->featured(new SlugScore($score, $method)))->toBe($outcome);
})->with([
    [100, SlugMethod::Exact, Outcome::Insert],
    [96, SlugMethod::Prefix, Outcome::Insert],
    [92, SlugMethod::Overlap, Outcome::Review],
    [88, SlugMethod::ReversePrefix, Outcome::Review],
    [69, SlugMethod::Overlap, Outcome::Nothing],
]);

it('never lets AI put a picture in alone', function (): void {
    $decision = new Decision(new Rules);

    expect($decision->aiFeatured(100))->toBe(Outcome::Review)
        ->and($decision->aiFeatured(69))->toBe(Outcome::Nothing)
        ->and($decision->aiHeading(95, 70))->toBe(Outcome::Insert)
        ->and($decision->aiHeading(95, 69))->toBe(Outcome::Review)
        ->and($decision->aiHeading(89, 100))->toBe(Outcome::Review)
        ->and($decision->aiHeading(69, 100))->toBe(Outcome::Nothing);
});

it('uses 90 and 70 for headings', function (int $score, Outcome $outcome): void {
    expect((new Decision(new Rules))->heading($score))->toBe($outcome);
})->with([[90, Outcome::Insert], [89, Outcome::Review], [70, Outcome::Review], [69, Outcome::Nothing]]);
