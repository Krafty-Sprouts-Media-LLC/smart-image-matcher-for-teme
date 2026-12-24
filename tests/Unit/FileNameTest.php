<?php

/**
 * Cleaning filenames, and taking years off them.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\FileName;

it('takes years and seasons off, and nothing else', function (string $slug, string $left): void {
    expect(FileName::withoutYears($slug))->toBe($left);
})->with([
    ['deer-hunting-season-in-kentucky-2026-27', 'deer-hunting-season-in-kentucky'],
    ['deer-hunting-season-in-kentucky-2025-2026', 'deer-hunting-season-in-kentucky'],
    ['pheasant-hunting-season-in-pennsylvania-26-27', 'pheasant-hunting-season-in-pennsylvania'],
    ['hunting-2026-guide', 'hunting-guide'],
    ['best-1911-pistols', 'best-1911-pistols'],
    ['winchester-1873-review', 'winchester-1873-review'],
    ['gifts-for-kids-11-12', 'gifts-for-kids-11-12'],
    ['best-10-20-gauge-shells', 'best-10-20-gauge-shells'],
    ['pets-allowed-12345', 'pets-allowed-12345'],
    ['covid-2026', 'covid-2026'],
]);

it('cleans a filename', function (string $filename, string $slug): void {
    expect(FileName::slug($filename))->toBe($slug);
})->with([
    ['Fly_Fishing in Ohio.JPG', 'fly-fishing-in-ohio'],
    ['fly-fishing-300x200.jpg', 'fly-fishing'],
    ['fly-fishing-scaled.webp', 'fly-fishing'],
    ['Forêt–Noire.jpg', 'foret-noire'],
    ['लोमड़ी.jpg', 'लोमड़ी'],
    ['best-binoculars-10x42.jpg', 'best-binoculars-10x42'],
    ['', ''],
]);

it('keeps an address as it is written', function (): void {
    expect(FileName::address('How-to-Score-an-Elk-6x6'))->toBe('how-to-score-an-elk-6x6');
});

it('takes off one copy number', function (string $slug, string $left): void {
    expect(FileName::withoutCopyNumber($slug))->toBe($left);
})->with([
    ['fly-fishing-2', 'fly-fishing'],
    ['fly-fishing-scaled-1', 'fly-fishing'],
    ['gifts-for-kids-11-12', 'gifts-for-kids-11-12'],
    ['smith-wesson-model-29', 'smith-wesson-model-29'],
    ['img-2231', 'img-2231'],
    ['fly-fishing', 'fly-fishing'],
]);
