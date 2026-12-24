<?php

/**
 * Reading headings and pictures out of an article's document.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\ArticleBody;
use KraftySprouts\SmartImageMatcher\Matching\Heading;
use KraftySprouts\SmartImageMatcher\Matching\HeadingChoice;
use KraftySprouts\SmartImageMatcher\Matching\Rules;
use KraftySprouts\SmartImageMatcher\Matching\Words;
use KraftySprouts\SmartImageMatcher\Tests\Support\Doc;

/** @return list<string> */
function headingTexts(Heading ...$headings): array
{
    return array_map(fn (Heading $heading): string => $heading->text, $headings);
}

it('tells repeated headings apart', function (): void {
    [$one, $two] = Doc::body(Doc::heading('Diet'), Doc::heading('diet'))->headings();

    expect($one->key())->not->toBe($two->key())->and($two->occurrence)->toBe(1);
});

it('keeps a heading’s key when text moves around it', function (): void {
    $before = Doc::body(Doc::heading('Diet'))->headings()[0]->key();
    $after = Doc::body(Doc::heading('Range'), Doc::picture('m1'), Doc::heading('Diet'))->headings()[1]->key();

    expect($after)->toBe($before);
});

it('sees a picture or gallery directly after a heading, and no further', function (): void {
    $body = Doc::body(
        Doc::heading('One'), Doc::picture('m1'),
        Doc::heading('Two'), Doc::gallery('m2', 'm3'),
        Doc::heading('Three'), Doc::paragraph('Words.'), Doc::picture('m1'),
    );

    expect(array_map(fn (Heading $heading): bool => $heading->hasPicture, $body->headings()))->toBe([true, true, false])
        ->and($body->pictureIds())->toBe(['m1', 'm2', 'm3']);
});

it('joins split text, skips empty headings and looks inside other blocks', function (): void {
    $split = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [
        ['type' => 'text', 'text' => 'Red '],
        ['type' => 'text', 'text' => 'Fox', 'marks' => [['type' => 'bold']]],
    ]];
    $callout = ['type' => 'callout', 'content' => [Doc::heading('Inside', 3), Doc::picture('m1')]];
    $headings = Doc::body($split, Doc::heading(''), Doc::heading('  '), $callout)->headings();

    expect(headingTexts(...$headings))->toBe(['Red Fox', 'Inside'])->and($headings[1]->hasPicture)->toBeTrue();
});

it('leaves out headings that repeat the one above', function (HeadingChoice $choice, array $left): void {
    $body = Doc::body(
        Doc::heading('Black Bear Diet'),
        Doc::heading('Black Bear Diet in Winter', 3),
        Doc::heading('Denning', 3),
        Doc::heading('Range'),
    );

    expect(headingTexts(...$body->headingsToMatch(new Rules(headings: $choice), new Words)))->toBe($left);
})->with([
    [HeadingChoice::Smart, ['Black Bear Diet', 'Denning', 'Range']],
    [HeadingChoice::MainOnly, ['Black Bear Diet', 'Range']],
    [HeadingChoice::All, ['Black Bear Diet', 'Black Bear Diet in Winter', 'Denning', 'Range']],
]);

it('never matches a title-size heading', function (): void {
    $body = Doc::body(Doc::heading('Bears', 1), Doc::heading('Range'));

    expect(headingTexts(...$body->headingsToMatch(new Rules(headings: HeadingChoice::All), new Words)))->toBe(['Range']);
});

it('reads an empty or broken document as having nothing', function (array $document): void {
    expect((new ArticleBody($document))->headings())->toBe([])
        ->and((new ArticleBody($document))->pictureIds())->toBe([]);
})->with([[[]], [['type' => 'doc']], [['type' => 'doc', 'content' => []]], [['type' => 'doc', 'content' => 'text']]]);

it('sees pictures inside steps and imported content', function (): void {
    $steps = ['type' => 'steps', 'attrs' => ['steps' => [['text' => 'Dig.', 'mediaId' => 'm1'], ['text' => 'Wait.', 'mediaId' => null]]]];
    $imported = ['type' => 'imported', 'attrs' => ['markup' => [['tag' => 'figure', 'children' => [['mediaId' => 'm2', 'alt' => '']]]]]];
    $body = Doc::body(Doc::heading('One'), $imported, Doc::heading('Two'), $steps);

    expect($body->pictureIds())->toBe(['m2', 'm1'])
        ->and(array_map(fn (Heading $heading): bool => $heading->hasPicture, $body->headings()))->toBe([true, false]);
});

it('keeps words apart at a line break', function (): void {
    $heading = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [
        ['type' => 'text', 'text' => 'Red'], ['type' => 'hardBreak'], ['type' => 'text', 'text' => "Fox\u{00A0}Den"],
    ]];

    expect(Doc::body($heading)->headings()[0]->text)->toBe('Red Fox Den');
});

it('leaves a list number out of what a heading is about', function (string $text, string $subject): void {
    expect(Doc::body(Doc::heading($text))->headings()[0]->subject())->toBe($subject);
})->with([
    ['12. Red Fox', 'Red Fox'],
    ['#3) Red Fox', 'Red Fox'],
    ['22 Long Rifle', '22 Long Rifle'],
    ['1911', '1911'],
]);
