<?php

/**
 * A heading against one picture's filename, title and alt text.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\HeadingScorer;
use KraftySprouts\SmartImageMatcher\Matching\LibraryImage;
use KraftySprouts\SmartImageMatcher\Matching\Words;

it('scores a picture for a heading', function (string $heading, LibraryImage $image, int $score): void {
    expect((new HeadingScorer(new Words))->score($heading, $image))->toBe($score);
})->with([
    'the same words' => ['Black Swallowtail', new LibraryImage('a', 'black-swallowtail.jpg'), 100],
    'inside a longer name' => ['Black Bear', new LibraryImage('a', 'black-bear-eating-fish.jpg'), 100],
    'a plural' => ['Red Foxes', new LibraryImage('a', 'red-fox.jpg'), 100],
    'an irregular plural' => ['Gray Wolves', new LibraryImage('a', 'gray-wolf.jpg'), 100],
    'two words of three' => ['Red Fox Den', new LibraryImage('a', 'red-fox.jpg'), 67],
    'only in the title' => ['Red Fox', new LibraryImage('a', 'IMG_1.jpg', 'Red Fox'), 100],
    'only in the alt text' => ['Red Fox', new LibraryImage('a', 'IMG_1.jpg', '', 'Red fox'), 72],
    'the start of a longer word' => ['Black Bear', new LibraryImage('a', 'black-bearded-dragon.jpg'), 48],
    'the end of a longer word' => ['Red Deer', new LibraryImage('a', 'injured-deer.jpg'), 55],
    'the other spelling' => ['Colors', new LibraryImage('a', 'colours.jpg'), 100],
    'an accent' => ['Piñon Jay', new LibraryImage('a', 'pinon-jay.jpg'), 100],
    'nothing shared' => ['Monarch Butterfly', new LibraryImage('a', 'grey-elephant.jpg'), 0],
    'no words in the heading' => ['???', new LibraryImage('a', 'red-fox.jpg'), 0],
]);
