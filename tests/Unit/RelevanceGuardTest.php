<?php

/**
 * Pictures that must never go under a heading. The cases are the WordPress plugin's own.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use KraftySprouts\SmartImageMatcher\Matching\LibraryImage;
use KraftySprouts\SmartImageMatcher\Matching\Refusal;
use KraftySprouts\SmartImageMatcher\Matching\RelevanceGuard;
use KraftySprouts\SmartImageMatcher\Matching\Rules;
use KraftySprouts\SmartImageMatcher\Matching\Words;

function relevanceGuard(): RelevanceGuard
{
    return new RelevanceGuard(new Rules, new Words);
}

it('refuses a picture from another place or on another topic', function (?Refusal $refusal, string $heading, string $title, string $file, string $alt = ''): void {
    expect(relevanceGuard()->refuses($heading, $title, new LibraryImage('m1', $file, '', $alt)))->toBe($refusal);
})->with([
    'another state' => [Refusal::AnotherPlace, 'Right-to-Farm Protections and Neighbor Disputes for Hobby Farms in Idaho', '', 'Right-to-Farm-Laws-in-Virginia.jpg'],
    'the state is in the title' => [Refusal::AnotherPlace, 'Dog and Cat Mounts: Why Federal Fur Law Blocks Commercial Sale', 'Selling Taxidermy in Alaska: The Legal Rules Every Seller Must Know', 'Dog-Chaining-Laws-in-Ohio.jpg'],
    'West Virginia for Virginia' => [Refusal::AnotherPlace, 'Manure and Animal Waste Duties on a Hobby Farm in Virginia', '', 'Animal-Waste-Disposal-Laws-in-West-Virginia.jpg'],
    'Virginia for West Virginia' => [Refusal::AnotherPlace, 'Right-to-Farm Protections and Neighbor Disputes for Hobby Farms in West Virginia', '', 'Right-to-Farm-Laws-in-Virginia.jpg'],
    'only the state, Kansas' => [Refusal::NoSharedTopic, 'Agricultural Property Tax Classification and Acreage Thresholds in Kansas', '', 'Bowfishing-laws-in-Kansas.jpg'],
    'only the state, Mississippi' => [Refusal::NoSharedTopic, 'Agricultural Property Tax Classification and Acreage Thresholds in Mississippi', '', 'Taxidermy-Laws-in-Mississippi.jpg'],
    'only words like law' => [Refusal::NoSharedTopic, 'Platform Rules vs New Jersey Law: Facebook Marketplace, Craigslist, and Classifieds', '', 'Neighbors-Dog-on-My-Property-Laws-in-New-Jersey.jpg'],
    'the same state and topic' => [null, 'Manure and Animal Waste Duties on a Hobby Farm in Montana', '', 'Animal-Waste-Disposal-Laws-in-Montana.jpg'],
    'the same, as a question' => [null, 'Is It Legal to Sell a Taxidermy Mount in Alaska?', 'Selling Taxidermy in Alaska', 'Taxidermy-Laws-in-Alaska.jpg'],
    'a picture of no state' => [null, 'Fencing, Containment, and Escape Liability for Hobby-Farm Animals in Arizona', '', 'Farm-Animals.jpg'],
    'an article of no state' => [null, 'Types of Lizards', 'Common Lizards', 'Types-Of-Lizards-In-California.jpg'],
    'the topic is in the alt text' => [null, 'Agricultural Property Tax Classification in Kansas', '', 'IMG-2231-kansas.jpg', 'Kansas farmland property tax map'],
]);

it('says which words are shared, without places and common ones', function (string $heading, string $file, array $shared): void {
    expect(relevanceGuard()->shared($heading, new LibraryImage('m1', $file)))->toBe($shared);
})->with([
    ['Manure and Animal Waste Duties on a Hobby Farm in Montana', 'Animal-Waste-Disposal-Laws-in-Montana.jpg', ['animal', 'waste']],
    ['Penalties for Unlicensed Online Animal Sales in New Jersey', 'Pet-Theft-Penalty-in-New-Jersey.jpg', ['penalty']],
]);
