<?php

/**
 * The picture named after an article, and nothing less sure.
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
use KraftySprouts\SmartImageMatcher\Matching\NamedPicture;
use KraftySprouts\SmartImageMatcher\Matching\Rules;

/**
 * @param  array<string, string>  $files  filenames by ID
 * @param  list<Article>  $others
 */
function namedPicture(string $slug, array $files, array $others = [], array $inBody = [], Rules $rules = new Rules): ?string
{
    $images = array_map(fn (string $id, string $file): LibraryImage => new LibraryImage($id, $file), array_keys($files), $files);

    return (new NamedPicture($rules))->for(new Article('a1', $slug, ''), $images, $inBody, fn (): array => $others)?->id;
}

it('takes the exact name before a second copy', function (): void {
    expect(namedPicture('red-fox', ['p2' => 'red-fox-2.jpg', 'p1' => 'red-fox.jpg']))->toBe('p1')
        ->and(namedPicture('red-fox', ['p2' => 'red-fox-2.jpg']))->toBe('p2');
});

it('takes nothing that only starts the same', function (): void {
    expect(namedPicture('red-fox-den-facts', ['p1' => 'red-fox-den.jpg']))->toBeNull()
        ->and(namedPicture('red-fox-den', ['p1' => 'red-fox-den-facts.jpg']))->toBeNull();
});

it('leaves another article’s featured image', function (): void {
    expect(namedPicture('red-fox', ['p1' => 'red-fox.jpg'], [new Article('a2', 'wolves', '', featuredImageId: 'p1')]))->toBeNull();
});

it('leaves a numbered picture to the article with that number', function (): void {
    $files = ['p1' => 'smith-wesson-model-7.jpg'];

    expect(namedPicture('smith-wesson-model', $files, [new Article('a2', 'smith-wesson-model-7', '')]))->toBeNull()
        ->and(namedPicture('smith-wesson-model', $files))->toBe('p1');
});

it('leaves a picture in the body, or on the list', function (): void {
    expect(namedPicture('red-fox', ['p1' => 'red-fox.jpg'], inBody: ['p1']))->toBeNull()
        ->and(namedPicture('red-fox', ['p1' => 'red-fox-2.jpg'], rules: new Rules(neverUse: ['red-fox.jpg'])))->toBeNull();
});
