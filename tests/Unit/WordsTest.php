<?php

/**
 * The words that carry a heading's meaning.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\Words;

it('keeps the words that carry meaning', function (string $text, array $words): void {
    expect((new Words)->terms($text))->toBe($words);
})->with([
    ["The Bird's Nest of a Robin", ['bird', 'nest', 'robin']],
    ['Io Moth Caterpillar', ['io', 'moth', 'caterpillar']],
    ['Can You Own a Squirrel?', ['squirrel']],
    ['wolves, foxes and babies', ['wolf', 'fox', 'baby']],
    ['Geese, mice and children', ['goose', 'mouse', 'child']],
    ['Deer species', ['deer', 'species']],
    ['Doves, hooves and leaves', ['dove', 'hoof', 'leaf']],
    ['Clothing sizes', ['clothing', 'size']],
    ['Colours of grey tyres', ['color', 'gray', 'tire']],
    ['Piñon Jay – forêt', ['pinon', 'jay', 'foret']],
    ["Red\u{00A0}Fox", ['red', 'fox']],
    ['Bird’s nest in the U.S.', ['bird', 'nest', 'us']],
    ['भालू', ['भालू']],
    ['???', []],
    ['', []],
]);
