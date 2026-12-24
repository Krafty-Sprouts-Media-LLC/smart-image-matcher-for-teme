<?php

/**
 * The site's choices, before anyone changes them.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\HeadingChoice;
use KraftySprouts\SmartImageMatcher\Matching\Rules;

it('starts from the choices in the design', function (): void {
    $rules = new Rules;

    expect($rules->insertAt)->toBe(90)
        ->and($rules->reviewAt)->toBe(70)
        ->and($rules->headings)->toBe(HeadingChoice::Smart)
        ->and($rules->places)->toHaveCount(51)->toContain('west virginia', 'district of columbia')
        ->and($rules->genericWords)->toBe(['law', 'rule', 'requirement', 'regulation', 'legal', 'state']);
});

it('refuses a review score above the insert score', function (): void {
    new Rules(insertAt: 60, reviewAt: 70);
})->throws(InvalidArgumentException::class);
