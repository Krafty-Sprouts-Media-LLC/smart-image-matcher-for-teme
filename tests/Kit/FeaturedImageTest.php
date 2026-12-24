<?php

/**
 * The plugin on a real Teme, through the testing kit. Never run it against a live site's database.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Teme\Contracts\Content\ItemRef;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

beforeEach(function (): void {
    $this->plugin = $this->plugin(dirname(__DIR__, 2))->enable();
    // Lets everything rest for longer than the plugin waits, then has it look.
    $this->look = function (): string {
        $this->travel(20)->minutes();
        $run = $this->plugin->runJob('set-featured');
        expect($run->state)->toBe('finished', $run->message);

        return $run->message;
    };
    // The working revision's featured image, straight from Teme's tables.
    $this->featured = function (ItemRef $item): ?string {
        $fields = DB::table('content_revisions')
            ->where('id', DB::table('contents')->where('id', $item->id)->value('working_revision_id'))
            ->value('fields');

        return json_decode((string) $fields, true)['01K5Z0F1ED00000000000000F6']['id'] ?? null;
    };
    $this->isLive = function (ItemRef $item): bool {
        $row = DB::table('contents')->where('id', $item->id)->first();

        return $row->status === 'published' && $row->published_revision_id === $row->working_revision_id;
    };
});

it('sets a picture named after a draft', function (): void {
    $item = $this->draft('Red Fox Diet');
    $picture = $this->upload('Red-Fox-Diet.png');

    expect(($this->look)())->toBe('Set 1 featured image.')
        ->and(($this->featured)($item))->toBe($picture->id);
});

it('works when the picture comes first', function (): void {
    $picture = $this->upload('red-fox-diet.png');
    $item = $this->draft('Red Fox Diet');
    ($this->look)();

    expect(($this->featured)($item))->toBe($picture->id);
});

it('updates a published article straight away', function (): void {
    $item = $this->publish('Red Fox Diet');
    $picture = $this->upload('red-fox-diet.png');
    ($this->look)();

    expect(($this->featured)($item))->toBe($picture->id)->and(($this->isLive)($item))->toBeTrue();
});

it('leaves a published article’s picture in the draft when told to', function (): void {
    $this->plugin->changeSettings(['publish' => false]);
    $item = $this->publish('Red Fox Diet');
    $picture = $this->upload('red-fox-diet.png');
    ($this->look)();

    expect(($this->featured)($item))->toBe($picture->id)->and(($this->isLive)($item))->toBeFalse();
});

it('waits until the article and the picture have been left alone', function (): void {
    $item = $this->draft('Red Fox Diet');
    $this->upload('red-fox-diet.png');

    expect($this->plugin->runJob('set-featured')->message)->toBe('Nothing to set.')
        ->and(($this->featured)($item))->toBeNull();
});

it('leaves a featured image that is there', function (): void {
    $item = $this->publish('Red Fox Diet', options: ['image' => true]);
    $before = ($this->featured)($item);
    $this->upload('red-fox-diet.png');
    ($this->look)();

    expect($before)->not->toBeNull()->and(($this->featured)($item))->toBe($before);
});

it('sets nothing for a name that is only close', function (string $file): void {
    $item = $this->draft('Red Fox Diet Facts');
    $this->upload($file);
    ($this->look)();

    expect(($this->featured)($item))->toBeNull();
})->with(['red-fox.png', 'red-fox-diet-facts-for-kids.png', 'grizzly-bear-diet.png']);

it('knows another season and a second copy', function (string $file): void {
    $item = $this->draft('Deer Season in Ohio 2026-27');
    $picture = $this->upload($file);
    ($this->look)();

    expect(($this->featured)($item))->toBe($picture->id);
})->with(['deer-season-in-ohio.png', 'deer-season-in-ohio-2025-26.png', 'deer-season-in-ohio-2.png']);

it('never sets a picture again once someone has taken it off', function (): void {
    $item = $this->draft('Red Fox Diet');
    $this->upload('red-fox-diet.png');
    ($this->look)();
    DB::table('smart_image_matcher_articles')->where('id', $item->id)->update(['featured_image_id' => null, 'tried_at' => null, 'unread' => true]);
    DB::table('content_revisions')
        ->where('id', DB::table('contents')->where('id', $item->id)->value('working_revision_id'))
        ->update(['fields' => '{}']);
    ($this->look)();

    expect(($this->featured)($item))->toBeNull();
});

it('leaves scheduled and trashed articles alone', function (): void {
    $scheduled = $this->draft('Red Fox Diet');
    $this->schedule($scheduled, new DateTimeImmutable('+3 days'));
    $trashed = $this->draft('Grey Wolf Diet');
    $this->trash($trashed);
    $this->upload('red-fox-diet.png');
    $this->upload('grey-wolf-diet.png');

    expect(($this->look)())->toBe('Nothing to set.')
        ->and(($this->featured)($scheduled))->toBeNull()
        ->and(($this->featured)($trashed))->toBeNull();
});

it('uses no filename on the list', function (): void {
    $this->plugin->changeSettings(['never_use' => "logo.png\nRed-Fox-Diet.png"]);
    $item = $this->draft('Red Fox Diet');
    $this->upload('red-fox-diet.png');
    ($this->look)();

    expect(($this->featured)($item))->toBeNull();
});

it('keeps to the content types chosen', function (): void {
    $this->plugin->changeSettings(['types' => ['page']]);
    $item = $this->draft('Red Fox Diet');
    $this->upload('red-fox-diet.png');
    ($this->look)();

    expect(($this->featured)($item))->toBeNull();
});

it('finds articles from before it was turned on', function (): void {
    $published = $this->publish('Red Fox Diet');
    $draft = $this->draft('Grey Wolf Diet');
    DB::table('smart_image_matcher_articles')->delete();
    expect($this->plugin->runJob('find-articles')->state)->toBe('finished');
    $fox = $this->upload('red-fox-diet.png');
    $wolf = $this->upload('grey-wolf-diet.png');

    expect(($this->look)())->toBe('Set 2 featured images.')
        ->and(($this->featured)($published))->toBe($fox->id)
        ->and(($this->featured)($draft))->toBe($wolf->id);
});

it('runs both jobs by itself', function (): void {
    expect($this->plugin->runSchedules())->toBe(2);
});

it('never publishes edits that are waiting', function (): void {
    $item = $this->publish('Red Fox Diet');
    // Someone saves an edit and doesn't publish it.
    $live = DB::table('contents')->where('id', $item->id)->value('published_revision_id');
    $edit = (array) DB::table('content_revisions')->where('id', $live)->first();
    $edit['id'] = strtolower((string) Str::ulid());
    $edit['title'] = 'Half finished';
    DB::table('content_revisions')->insert($edit);
    DB::table('contents')->where('id', $item->id)->update(['working_revision_id' => $edit['id']]);
    $picture = $this->upload('red-fox-diet.png');
    ($this->look)();

    expect(($this->featured)($item))->toBe($picture->id)
        ->and(($this->isLive)($item))->toBeFalse()
        ->and(DB::table('contents')->where('id', $item->id)->value('published_revision_id'))->toBe($live);
});

it('leaves an article that shows the picture already', function (): void {
    $item = $this->draft('Red Fox Diet');
    $picture = $this->upload('red-fox-diet.png');
    DB::table('content_revisions')
        ->where('id', DB::table('contents')->where('id', $item->id)->value('working_revision_id'))
        ->update(['document' => json_encode(['type' => 'doc', 'content' => [
            ['type' => 'image', 'attrs' => ['id' => '01K5Z9P2QH7N3X4C8V6B0M1T3A', 'mediaId' => $picture->id]],
        ]])]);

    expect(($this->look)())->toBe('Nothing to set.')->and(($this->featured)($item))->toBeNull();
});
