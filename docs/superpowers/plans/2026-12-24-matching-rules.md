# Matching Rules Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build and test the rules that decide which library picture fits an article and each of its headings, with no site, database or library access.

**Architecture:** Small readonly classes under `src/Matching` take plain values and answer plain values. They are ported from the WordPress plugin at 3.7.13. `ArticleMatcher` joins them and asks for pictures through one interface, `Library\Candidates`, which nothing implements until temecms/teme#1411 ships.

**Tech Stack:** PHP 8.4, Pest and Pint from balafama's `vendor`. Nothing else.

**Spec:** `docs/superpowers/specs/2026-12-24-smart-image-matcher-design.md`

**Ported from (read only):** the WordPress plugin's repository, called `WP/` below.

## Global Constraints

- Namespace `KraftySprouts\SmartImageMatcher\`, from `src/`. Every file has `declare(strict_types=1);` and a file header like the sibling plugins': one plain sentence, `@package krafty-sprouts/smart-image-matcher`, `@since 0.1.0`, `@license GPL-2.0-or-later`.
- Classes are `final readonly`. No static or global state, no Laravel, no `App\` classes, no new Composer libraries.
- Media and article IDs are strings, never integers.
- Insert at 90 or more, review from 70, nothing under 70. Both numbers come from `Rules`.
- Only 20xx is a year.
- Work only in this plugin's folder. Never start Teme's own test suite, never touch balafama's database.
- No `teme-plugin.json` yet: the plugin must not be enabled on a site before #1411.
- One test run at a time on this PC.
- Commits stay on this PC; no remote is created.

**Test command**, from the plugin's folder in Git Bash (`TESTS` below):

```bash
PHP="$(cygpath "$USERPROFILE")/.config/herd/bin/php84/php.exe"
"$PHP" ../../../vendor/bin/pest --configuration=phpunit.xml
```

Add `--filter='<words>'` for one test. **Style check** (`STYLE`): `"$PHP" ../../../vendor/bin/pint --config=pint.json --test src tests`.

## Review Focus

1. **Numbers that are part of a name.** `gifts-for-kids-11-12.jpg` must never go into "gifts-for-kids-8-10". WordPress strips every trailing number and does this wrong. (Task 2)
2. **Accented and non-English text.** A French heading or `forêt-noire.jpg` gives no match rather than an error or a wrong one. (Tasks 3 and 6)
3. **Camera filenames** (`IMG_2231.jpg`, `DSC-0042.jpg`) never match an article by number. (Task 2)
4. **Headings the editor allows but the rules may not expect:** empty, only punctuation, split over several text nodes, or inside another block. (Task 5)
5. **An article with an empty address,** as a new draft may have, gets no featured match. (Task 2)

## Files

| File | What it does |
|---|---|
| `src/Matching/Rules.php` | The site's choices: thresholds, words, places, pictures never to use |
| `src/Matching/LibraryImage.php`, `Article.php` | The plain values matched |
| `src/Matching/FileName.php` | Cleans filenames, removes years |
| `src/Matching/SlugMatcher.php`, `SlugScore.php`, `SlugMethod.php` | Article address against filename |
| `src/Matching/Words.php` | Keywords, stems, spellings |
| `src/Matching/RelevanceGuard.php`, `Refusal.php` | Refuses other places and unrelated topics |
| `src/Matching/HeadingScorer.php` | Heading against one picture |
| `src/Matching/Heading.php`, `ArticleBody.php`, `HeadingChoice.php` | Reads headings and used pictures from Teme's document |
| `src/Matching/Outcome.php`, `Decision.php` | Insert, review or nothing |
| `src/Library/Candidates.php` | What the rules need from the library; carries the #1411 note |
| `src/Matching/Ownership.php` | Whether a picture is another article's |
| `src/Matching/ArticleMatcher.php`, `Pick.php`, `Fill.php` | Joins the rules for one article |

---

### Task 1: The package, its tests and the site's choices

**Files:**
- Create: `composer.json`, `phpunit.xml`, `pint.json` (copy `../imgverse/pint.json`), `.gitignore`, `LICENSE` (copy `../imgverse/LICENSE`), `README.md`, `CHANGELOG.md`, `AGENTS.md`, `CLAUDE.md` (as `../imgverse/CLAUDE.md`), `tests/bootstrap.php`
- Create: `src/Matching/Rules.php`, `src/Matching/HeadingChoice.php`, `src/Matching/LibraryImage.php`, `src/Matching/Article.php`
- Test: `tests/Unit/RulesTest.php`

**Interfaces:**
- Produces: `enum HeadingChoice: string { Smart = 'smart'; MainOnly = 'main'; All = 'all' }`
- Produces: `LibraryImage(string $id, string $filename, string $title = '', string $alt = '')`
- Produces: `Article(string $id, string $slug, string $title, string $language = 'en', ?string $featuredImageId = null, array $translationIds = [])`
- Produces: `Rules(int $insertAt = 90, int $reviewAt = 70, HeadingChoice $headings = HeadingChoice::Smart, int $overlap = 70, array $shortWords = ['io'], array $genericWords = self::GENERIC_WORDS, array $places = self::US_PLACES, array $neverUse = [], array $placeholderIds = [])`. The lists are `list<string>`.

- [ ] **Step 1: Set up the package.** `git init -b main`. `composer.json` follows `../schedulely-for-teme/composer.json`, with name `krafty-sprouts/smart-image-matcher`, `php ^8.4`, `teme/contracts ^2.14` and the PSR-4 line for this namespace. `.gitignore` holds `/vendor/`, `/.phpunit.cache/`, `composer.lock`, `.env`.

`tests/bootstrap.php` loads Composer's classes only, never the site:

```php
$teme = getenv('TEME_PATH') ?: dirname(__DIR__, 4);
$loader = require $teme.'/vendor/autoload.php';
$loader->addPsr4('KraftySprouts\\SmartImageMatcher\\', dirname(__DIR__).'/src/');
```

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="tests/bootstrap.php" colors="true" cacheDirectory=".phpunit.cache" failOnWarning="true" failOnRisky="true">
    <testsuites><testsuite name="Unit"><directory>tests/Unit</directory></testsuite></testsuites>
    <source><include><directory>src</directory></include></source>
</phpunit>
```

- [ ] **Step 2: Write the failing test**

```php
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
```

- [ ] **Step 3: Run `TESTS`.** Expected: FAIL, class `Rules` not found.
- [ ] **Step 4: Write the four classes.** Copy `US_PLACES` and `GENERIC_WORDS` from `WP/src/Domain/RelevanceGuard.php`.
- [ ] **Step 5: Run `TESTS` and `STYLE`.** Expected: 2 passed; no style errors.
- [ ] **Step 6: Write the documents.** `README.md`: what the plugin is for, and that it can't be used until temecms/teme#1411 ships. `CHANGELOG.md`: a `0.1.0` heading, unreleased. `AGENTS.md`, in the shape of `../imgverse/AGENTS.md`: the no-workarounds rule, where things are, the test command, and that these tests need no database.
- [ ] **Step 7: Commit** everything, the design, this plan and `FINDINGS.md` included: `chore: package, tests and the site's choices`

### Task 2: Match an article's address to a filename

**Files:**
- Create: `src/Matching/FileName.php`, `SlugMethod.php`, `SlugScore.php`, `SlugMatcher.php`
- Test: `tests/Unit/FileNameTest.php`, `tests/Unit/SlugMatcherTest.php`

**Interfaces:**
- Produces: `FileName::slug(string $filename): string` (static): lower case, extension, `-scaled` and `-300x200` endings gone, every other run of characters a hyphen
- Produces: `FileName::withoutYears(string $slug): string` (static)
- Produces: `FileName::withoutCopyNumber(string $slug): string` (static): takes off one ending of `-1` to `-99`, then any `-scaled` or size left
- Produces: `enum SlugMethod { Exact, Prefix, ReversePrefix, Overlap, HeldTerms, None }`, with `isSure(): bool` (Exact, Prefix) and `namesTheArticle(): bool` (Exact, Prefix, ReversePrefix)
- Produces: `SlugScore(int $score, SlugMethod $method)`
- Produces: `SlugMatcher::score(string $articleSlug, string $filename): SlugScore`

- [ ] **Step 1: Write the failing tests**

```php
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

it('scores a filename against an article', function (string $article, string $file, int $score, SlugMethod $method): void {
    $found = (new SlugMatcher)->score($article, $file);
    expect($found->score)->toBe($score)->and($found->method)->toBe($method);
})->with([
    'the same name' => ['fly-fishing-in-ohio', 'Fly-Fishing-in-Ohio.jpg', 100, SlugMethod::Exact],
    'a second copy' => ['fly-fishing-in-ohio', 'fly-fishing-in-ohio-2.jpg', 100, SlugMethod::Exact],
    'a scaled copy' => ['fly-fishing-in-ohio', 'fly-fishing-in-ohio-scaled-1.jpg', 100, SlugMethod::Exact],
    'another season' => ['deer-season-in-kentucky-2026-27', 'deer-season-in-kentucky-2025-26.jpg', 100, SlugMethod::Exact],
    'a copy of a season' => ['deer-season-in-kentucky-2026-27', 'deer-season-in-kentucky-25-26-1.jpg', 100, SlugMethod::Exact],
    'the start of the address' => ['american-goldfinch-winter-diet', 'american-goldfinch.jpg', 96, SlugMethod::Prefix],
    'more than the address' => ['american-goldfinch', 'american-goldfinch-perched.jpg', 88, SlugMethod::ReversePrefix],
    'one word differs' => ['bass-fishing-regulations-in-rhode-island', 'bass-fishing-season-in-rhode-island.jpg', 75, SlugMethod::HeldTerms],
    'one word only' => ['fox-hunting-in-ohio', 'fox.jpg', 0, SlugMethod::None],
    'a camera name' => ['best-dog-food', 'IMG_2231.jpg', 0, SlugMethod::None],
    'an empty address' => ['', 'fox-den.jpg', 0, SlugMethod::None],
]);

it('keeps numbers that are part of the name', function (string $article, string $file): void {
    expect((new SlugMatcher)->score($article, $file)->method->isSure())->toBeFalse();
})->with([
    'another age range' => ['gifts-for-kids-8-10', 'gifts-for-kids-11-12.jpg'],
    'a range for a plain article' => ['gifts-for-kids', 'gifts-for-kids-11-12.jpg'],
    'another model' => ['best-1911-pistols', 'best-pistols.jpg'],
]);

it('still knows its own number', function (): void {
    expect((new SlugMatcher)->score('gifts-for-kids-11-12', 'gifts-for-kids-11-12.jpg')->score)->toBe(100);
});
```

- [ ] **Step 2: Run them.** Expected: FAIL, classes not found.
- [ ] **Step 3: Write the classes.** Port `withoutYears()`, `scoreSlugMatch()`, `slugTerms()` with its stop words, and `hasDistinguishingTermConflict()` from `WP/src/FeaturedImages/FeaturedImageService.php`, and `normalizeImageSlug()` from `WP/src/Settings/Sanitizer.php`. Don't port `peelWpMediaCopySuffix()`, which takes off every number. In `score()`, compare in this order:
  1. Both slugs as cleaned. Equal is Exact.
  2. Both without years. Equal is Exact.
  3. When the article's slug from 2 doesn't end in a number, take one copy number off the filename, then years again. Equal is Exact.
  4. The rest of `scoreSlugMatch()`, on the slugs from the last step reached.
- [ ] **Step 4: Run `TESTS` and `STYLE`.** Expected: all pass.
- [ ] **Step 5: Record the difference** from WordPress in a new `DECISIONS.md` as `D-01 One copy number, not all of them`, with the `gifts-for-kids` example.
- [ ] **Step 6: Commit:** `feat: match an article's address to a filename`

### Task 3: Words

**Files:**
- Create: `src/Matching/Words.php`
- Test: `tests/Unit/WordsTest.php`

**Interfaces:**
- Produces: `Words(array $shortWords = ['io'])`
- Produces: `keywords(string $text): list<string>`: stemmed, stop words gone, both spellings added
- Produces: `indexTerms(string $text): list<string>`: the same without the added spellings
- Produces: `stem(string $word): string`, `same(string $one, string $other): bool`

- [ ] **Step 1: Write the failing tests**

```php
it('keeps the words that carry meaning', function (string $text, array $words): void {
    expect((new Words)->indexTerms($text))->toBe($words);
})->with([
    ["The Bird's Nest of a Robin", ['bird', 'nest', 'robin']],
    ['Io Moth Caterpillar', ['io', 'moth', 'caterpillar']],
    ['Can You Own a Squirrel?', ['squirrel']],
    ['wolves, foxes and babies', ['wolf', 'fox', 'baby']],
    ['Geese, mice and children', ['goose', 'mouse', 'child']],
    ['Deer species', ['deer', 'species']],
    ['???', []],
    ['', []],
]);

it('knows both spellings', function (): void {
    expect((new Words)->keywords('Color'))->toBe(['color', 'colour'])
        ->and((new Words)->same('grey', 'gray'))->toBeTrue()
        ->and((new Words)->same('birds', 'bird'))->toBeTrue()
        ->and((new Words)->same('butterfly', 'elephant'))->toBeFalse();
});

it('reads accented text without failing', function (): void {
    expect((new Words)->indexTerms('Forêt'))->each->toMatch('/^[a-z0-9]+$/');
});
```

- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Port `WP/src/Domain/Normalizer.php`.** Its lists become class constants, and the settings lookup becomes `$shortWords`. Keep the rules and their order, with one fix: `stemWord()` returns an irregular plural unchanged before it can look up its singular, so "Gray Wolves" scores 67 against `gray-wolf.jpg`. Look up the singular first. Record it in `DECISIONS.md` as `D-02 Irregular plurals find their singular`.
- [ ] **Step 4: Run `TESTS` and `STYLE`.** Expected: all pass.
- [ ] **Step 5: Commit:** `feat: words, stems and spellings`

### Task 4: Score a picture for a heading, and refuse wrong ones

**Files:**
- Create: `src/Matching/Refusal.php`, `RelevanceGuard.php`, `HeadingScorer.php`
- Test: `tests/Unit/RelevanceGuardTest.php`, `tests/Unit/HeadingScorerTest.php`

**Interfaces:**
- Consumes: `Words`, `Rules`, `LibraryImage`
- Produces: `enum Refusal { AnotherPlace, NoSharedTopic }`
- Produces: `RelevanceGuard(Rules $rules, Words $words)` with `refuses(string $heading, string $articleTitle, LibraryImage $image): ?Refusal` and `shared(string $heading, LibraryImage $image): list<string>`
- Produces: `HeadingScorer(Words $words)` with `score(string $heading, LibraryImage $image): int`

- [ ] **Step 1: Write the failing guard tests.** Port every case in `WP/tests/phpunit/Domain/RelevanceGuardTest.php` and the two `sharedTopicTerms` cases in `ReviewHelpersTest.php`, with the same strings. `PLACE_CONFLICT` becomes `Refusal::AnotherPlace`, `NO_SHARED_TOPIC` becomes `Refusal::NoSharedTopic`, and `''` becomes `null`.
- [ ] **Step 2: Write the failing scorer tests**

```php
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
    'nothing shared' => ['Monarch Butterfly', new LibraryImage('a', 'grey-elephant.jpg'), 0],
    'no words in the heading' => ['???', new LibraryImage('a', 'red-fox.jpg'), 0],
]);
```

- [ ] **Step 3: Run them.** Expected: FAIL.
- [ ] **Step 4: Port both classes** from `WP/src/Domain/RelevanceGuard.php` (`rejectReason()`, `sharedTopicTerms()` and their helpers) and `Matcher::calculateScore()` in `WP/src/Domain/Matcher.php`. Leave out the filters, the running count, and the stemming and spelling switches, which are always on here.
- [ ] **Step 5: Run `TESTS` and `STYLE`.** Expected: all pass. If a score differs, run the same case through the WordPress class before changing either the test or the port.
- [ ] **Step 6: Commit:** `feat: score pictures for a heading and refuse wrong ones`

### Task 5: Read an article's headings and pictures

**Files:**
- Create: `src/Matching/Heading.php`, `src/Matching/ArticleBody.php`
- Test: `tests/Unit/ArticleBodyTest.php`

**Interfaces:**
- Consumes: `Words`, `Rules`, `HeadingChoice`
- Produces: `Heading(int $level, string $text, int $occurrence, bool $hasPicture)` with `key(): string`, the `sha1` of `"{level}:{lower-case text}:{occurrence}"`. `$occurrence` counts from 0 among headings of the same level and text.
- Produces: `ArticleBody(array $document)`, a Tiptap document, with `headings(): list<Heading>`, `headingsToMatch(Rules $rules, Words $words): list<Heading>` and `pictureIds(): list<string>` (from `image` nodes' `attrs.mediaId` and `gallery` nodes' `attrs.mediaIds`, each once)

- [ ] **Step 1: Write the failing tests**

```php
function heading(string $text, int $level = 2): array
{
    return ['type' => 'heading', 'attrs' => ['level' => $level], 'content' => $text === '' ? [] : [['type' => 'text', 'text' => $text]]];
}

function picture(string $id): array
{
    return ['type' => 'image', 'attrs' => ['id' => str_repeat('A', 26), 'mediaId' => $id]];
}

function body(array ...$nodes): ArticleBody
{
    return new ArticleBody(['type' => 'doc', 'content' => $nodes]);
}

it('tells repeated headings apart', function (): void {
    [$one, $two] = body(heading('Diet'), heading('diet'))->headings();
    expect($one->key())->not->toBe($two->key())->and($two->occurrence)->toBe(1);
});

it('keeps a heading’s key when text moves around it', function (): void {
    $before = body(heading('Diet'))->headings()[0]->key();
    $after = body(heading('Range'), picture('m1'), heading('Diet'))->headings()[1]->key();
    expect($after)->toBe($before);
});

it('sees a picture or gallery directly after a heading, and no further', function (): void {
    $paragraph = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Words.']]];
    $gallery = ['type' => 'gallery', 'attrs' => ['mediaIds' => ['m2', 'm3']]];
    $body = body(heading('One'), picture('m1'), heading('Two'), $gallery, heading('Three'), $paragraph, picture('m1'));
    expect(array_map(fn (Heading $h): bool => $h->hasPicture, $body->headings()))->toBe([true, true, false])
        ->and($body->pictureIds())->toBe(['m1', 'm2', 'm3']);
});

it('joins split text, skips empty headings and looks inside other blocks', function (): void {
    $split = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Red '], ['type' => 'text', 'text' => 'Fox', 'marks' => [['type' => 'bold']]]]];
    $callout = ['type' => 'callout', 'content' => [heading('Inside', 3)]];
    $texts = array_map(fn (Heading $h): string => $h->text, body($split, heading(''), heading('  '), $callout)->headings());
    expect($texts)->toBe(['Red Fox', 'Inside']);
});

it('leaves out headings that repeat the one above', function (HeadingChoice $choice, array $left): void {
    $body = body(heading('Black Bear Diet'), heading('Black Bear Diet in Winter', 3), heading('Denning', 3), heading('Range'));
    $kept = $body->headingsToMatch(new Rules(headings: $choice), new Words);
    expect(array_map(fn (Heading $h): string => $h->text, $kept))->toBe($left);
})->with([
    [HeadingChoice::Smart, ['Black Bear Diet', 'Denning', 'Range']],
    [HeadingChoice::MainOnly, ['Black Bear Diet', 'Range']],
    [HeadingChoice::All, ['Black Bear Diet', 'Black Bear Diet in Winter', 'Denning', 'Range']],
]);

it('reads an empty or broken document as having nothing', function (array $document): void {
    expect((new ArticleBody($document))->headings())->toBe([])->and((new ArticleBody($document))->pictureIds())->toBe([]);
})->with([[[]], [['type' => 'doc']], [['type' => 'doc', 'content' => []]]]);
```

- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Write the classes.** `headingsToMatch()` ports `filterByHierarchy()` and `calculateKeywordOverlap()` from `WP/src/Domain/Matcher.php`. H1 is never matched. Text is lower-cased with `mb_strtolower`.
- [ ] **Step 4: Run `TESTS` and `STYLE`.** Expected: all pass.
- [ ] **Step 5: Commit:** `feat: read headings and pictures from an article`

### Task 6: Decide for a whole article

**Files:**
- Create: `src/Matching/Outcome.php`, `Decision.php`, `Ownership.php`, `Pick.php`, `Fill.php`, `ArticleMatcher.php`, `src/Library/Candidates.php`
- Modify: `FINDINGS.md`: the #1411 row names `Library\Candidates` as the place that carries the comment, until `LibraryIndexer` is written
- Test: `tests/Unit/DecisionTest.php`, `tests/Unit/OwnershipTest.php`, `tests/Unit/ArticleMatcherTest.php`, `tests/Support/FakeLibrary.php`

**Interfaces:**
- Consumes: everything above
- Produces: `enum Outcome { Insert, Review, Nothing }`, `enum Fill: string { Both = 'both'; Featured = 'featured'; Headings = 'headings' }`
- Produces: `Decision(Rules $rules)` with `featured(SlugScore $score): Outcome`, `heading(int $score): Outcome`, `aiFeatured(int $aiScore): Outcome`, `aiHeading(int $aiScore, int $wordScore): Outcome`
- Produces: `interface Candidates`: `forSlug(string $slug): list<LibraryImage>`, `forWords(array $terms): list<LibraryImage>`, `articlesFor(LibraryImage $image): list<Article>` (live articles that have it as featured image, or whose slug may match its filename)
- Produces: `Ownership(SlugMatcher $slugs, Rules $rules)` with `isAnothers(LibraryImage $image, Article $article, array $others, bool $featuredOnly = false): bool`
- Produces: `Pick(string $slot, Outcome $outcome, ?LibraryImage $image, int $score, array $shared)`. `$slot` is `'featured'` or a heading's key.
- Produces: `ArticleMatcher(Rules $rules, Candidates $library)` with `match(Article $article, ArticleBody $body, Fill $fill = Fill::Both, bool $replaceFeatured = false, array $refused = []): list<Pick>`. `$refused` is `array<slot, list<image id>>`.

- [ ] **Step 1: Write `Candidates`** with this comment above it:

```php
/**
 * What the matching rules need from the site's library and articles.
 *
 * Nothing implements this yet: Teme gives a plugin no way to list or search
 * the files already in the library (https://github.com/temecms/teme/issues/1411).
 * When it does, Library\LibraryIndexer fills the plugin's own tables and
 * answers this from them. Don't work around it before then.
 */
```

- [ ] **Step 2: Write the failing decision tests**

```php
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
```

- [ ] **Step 3: Write the failing ownership tests**, one for each line. Picture `p1` is `deer-season-in-ohio.jpg`; the article is `best-deer-stands`, ID `a1`:
  - the featured image of article `a2` (`deer-rifles`) → true
  - its filename names `a2` (`deer-season-in-ohio-rules`), which has no featured image → true, and false with `featuredOnly`
  - `a2` in the list is `a1` itself → false
  - the article is `deer-season-in-ohio-2026-27` and `a2`, which has it as featured image, is `deer-season-in-ohio-2025-26` → false
  - `a2` is among the article's `translationIds` → false
  - `p1` is in `placeholderIds` and is `a2`'s featured image → false with `featuredOnly`
  - `others` is empty → false
- [ ] **Step 4: Write the failing article tests** with `FakeLibrary implements Candidates`, which is given its images and articles and returns them all. Each line is one test, asserting slot, outcome and image ID:
  - `deer-season-in-ohio-2026-27` with `deer-season-in-ohio.jpg` → featured, Insert
  - the article has a featured image → no featured pick; with `replaceFeatured` → one
  - two filenames start the address (`grizzly-bear.jpg`, `grizzly-bear-diet.jpg` for `grizzly-bear-diet-in-montana`) → the longer
  - a refused featured image → the next best, or Nothing when there is none
  - an image in `neverUse` (given as a filename, compared cleaned) → never picked, for either kind of slot
  - headings "Red Fox" and "Red Fox Den" with only `red-fox-den.jpg` → used once
  - the article's featured image, or a featured match picked in the same call → never under a heading, with `Fill::Headings` too
  - an image already in the body → not picked again
  - a heading with a picture → no pick for it
  - the best image is another article's → the second best; after five that are another's → Nothing
  - an image for Texas, in an article titled "Hunting in Ohio" → Nothing
  - an article in `fr` → featured only; `en-GB` → headings too
  - an image refused for one heading → still offered for another
  - `Fill::Featured` → no heading picks
- [ ] **Step 5: Run them.** Expected: FAIL.
- [ ] **Step 6: Write the classes.** `ArticleMatcher` follows `processFeatured()` and `processHeadings()` in `WP/src/Domain/ArticleProcessor.php` up to the decision, and writes nothing. It differs in two ways the design asks for: a refused or taken featured image gives way to the next best, and translations count as the same article.
- [ ] **Step 7: Run `TESTS` and `STYLE`.** Expected: all pass.
- [ ] **Step 8: Update** `FINDINGS.md` and `CHANGELOG.md`.
- [ ] **Step 9: Commit:** `feat: decide which pictures an article gets`

---

## After this plan

Nothing runs on a site yet. The index, runs, writing, AI and the two pages get their own plan once temecms/teme#1411 ships and balafama is updated to that release.
