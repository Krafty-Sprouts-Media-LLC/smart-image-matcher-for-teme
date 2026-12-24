<?php

/**
 * Sets featured images from pictures named after their articles.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Jobs;

use DateTimeImmutable;
use KraftySprouts\SmartImageMatcher\Matching\Article;
use KraftySprouts\SmartImageMatcher\Matching\ArticleBody;
use KraftySprouts\SmartImageMatcher\Matching\LibraryImage;
use KraftySprouts\SmartImageMatcher\Matching\NamedPicture;
use KraftySprouts\SmartImageMatcher\Options;
use KraftySprouts\SmartImageMatcher\Say;
use KraftySprouts\SmartImageMatcher\Storage\Index;
use Teme\Contracts\Content\ContentReader;
use Teme\Contracts\Content\ContentWriter;
use Teme\Contracts\Content\ItemBodyReader;
use Teme\Contracts\Content\ItemChanges;
use Teme\Contracts\Content\ItemRef;
use Teme\Contracts\Content\ItemSnapshot;
use Teme\Contracts\Content\ReadRefused;
use Teme\Contracts\Content\WriteRefused;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;
use Teme\Contracts\Jobs\Jobs;
use Teme\Contracts\Jobs\QueueOptions;

final readonly class SetFeatured implements JobHandler
{
    /** How long an article and a picture must have been left alone, so nobody has the article open. */
    private const string REST = '-15 minutes';

    private const int READS = 200;

    private const int WRITES = 25;

    public function __construct(
        private Index $index,
        private Options $options,
        private ContentReader $content,
        private ItemBodyReader $bodies,
        private ContentWriter $writer,
        private Jobs $jobs,
    ) {}

    public function handle(JobContext $context): void
    {
        $before = now()->toDateTimeImmutable()->modify(self::REST);
        $unread = $this->index->unread(self::READS);

        foreach ($unread as $done => $id) {
            $this->index->read($id, $this->draft($id, $context->personId()));

            if ($done % 25 === 0) {
                $context->progress($done, count($unread), Say::it('Reading articles.'));
            }
        }

        $due = $this->index->due($this->options->types(), $before, self::WRITES);
        $pictures = new NamedPicture($this->options->rules());
        $set = 0;

        foreach ($due as $done => $id) {
            $context->progress($done, count($due), Say::it('Setting featured images.'));
            $set += (int) $this->fill($id, $pictures, $before, $context->personId());
            $this->index->tried($id, $before);
        }

        if (count($unread) === self::READS || count($due) === self::WRITES) {
            $this->jobs->queue('set-featured', options: new QueueOptions(uniqueKey: 'more'));
        }

        $context->summary(match ($set) {
            0 => Say::it('Nothing to set.'),
            1 => Say::it('Set 1 featured image.'),
            default => Say::it('Set :count featured images.', ['count' => $set]),
        });
    }

    private function fill(string $id, NamedPicture $pictures, DateTimeImmutable $before, string $personId): bool
    {
        $draft = $this->draft($id, $personId);

        // Teme doesn't say which revision is scheduled, so a scheduled article is
        // left alone: https://github.com/temecms/teme/issues/1417
        if ($draft === null || ! empty($draft->fields['featured_image']) || $draft->scheduledFor !== null
            || ! in_array($draft->item->status, ['draft', 'review', 'published'], true)) {
            return false;
        }

        $image = $pictures->for(
            new Article($id, $draft->slug, $draft->item->title, $draft->item->language, translationIds: array_map(static fn (ItemRef $item): string => $item->id, $draft->translations)),
            $this->index->picturesFor($id, $draft->slug, $before),
            new ArticleBody($draft->body)->pictureIds(),
            $this->index->articlesFor(...),
        );

        return $image !== null && $this->set($draft, $image, $personId);
    }

    private function set(ItemSnapshot $draft, LibraryImage $image, string $personId): bool
    {
        $goesLive = $this->options->publishes() && $this->nothingWaits($draft);

        try {
            $item = $this->writer->change($draft->item, new ItemChanges(featuredImage: $image->id), $personId);
        } catch (WriteRefused) {
            return false;
        }

        $this->index->given($draft->item->id, $image->id);

        if ($goesLive) {
            try {
                $this->writer->publish($item, $personId);
            } catch (WriteRefused) {
                // The picture waits in the draft.
            }
        }

        return true;
    }

    /** Whether an article is published with no edits waiting, so publishing it again releases only the picture. */
    private function nothingWaits(ItemSnapshot $draft): bool
    {
        if ($draft->item->status !== 'published' || $draft->visibility !== 'public') {
            return false;
        }

        try {
            return $this->bodies->body($draft->item->id)->revisionId === $draft->revisionId;
        } catch (ReadRefused) {
            return false;
        }
    }

    private function draft(string $id, string $personId): ?ItemSnapshot
    {
        try {
            return $this->content->draft($id, $personId);
        } catch (ReadRefused) {
            return null;
        }
    }
}
