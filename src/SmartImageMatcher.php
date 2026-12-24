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

namespace KraftySprouts\SmartImageMatcher;

use KraftySprouts\SmartImageMatcher\Jobs\FindArticles;
use KraftySprouts\SmartImageMatcher\Jobs\SetFeatured;
use KraftySprouts\SmartImageMatcher\Storage\Index;
use Teme\Contracts\Content\ContentDeleted;
use Teme\Contracts\Content\ContentPublished;
use Teme\Contracts\Content\ContentReader;
use Teme\Contracts\Content\ContentRestored;
use Teme\Contracts\Content\ContentSaved;
use Teme\Contracts\Content\ContentScheduled;
use Teme\Contracts\Content\ContentTrashed;
use Teme\Contracts\Content\ContentUnpublished;
use Teme\Contracts\Content\ContentWriter;
use Teme\Contracts\Content\ItemBodyReader;
use Teme\Contracts\Hooks\Hooks;
use Teme\Contracts\Jobs\Jobs;
use Teme\Contracts\Jobs\PluginHasJobs;
use Teme\Contracts\Media\MediaDeleted;
use Teme\Contracts\Media\MediaRestored;
use Teme\Contracts\Media\MediaStored;
use Teme\Contracts\Media\MediaTrashed;
use Teme\Contracts\Plugins\Plugin;
use Teme\Contracts\Settings\SettingsReader;

final readonly class SmartImageMatcher implements Plugin, PluginHasJobs
{
    private Index $index;

    private Options $options;

    public function __construct(
        private ContentReader $content,
        private ItemBodyReader $bodies,
        private ContentWriter $writer,
        private Jobs $jobs,
        SettingsReader $settings,
    ) {
        $this->index = new Index;
        $this->options = new Options($settings);
    }

    /** The hooks only note what changed. The work waits for a job. */
    public function register(Hooks $hooks): void
    {
        $hooks->on(MediaStored::class, fn (MediaStored $e) => $this->index->keepPicture($e->media));
        $hooks->on(MediaTrashed::class, fn (MediaTrashed $e) => $this->index->trashPicture($e->media->id));
        $hooks->on(MediaRestored::class, fn (MediaRestored $e) => $this->index->trashPicture($e->media->id, false));
        $hooks->on(MediaDeleted::class, fn (MediaDeleted $e) => $this->index->forgetPicture($e->media->id));

        foreach ([ContentSaved::class, ContentScheduled::class, ContentPublished::class, ContentUnpublished::class, ContentRestored::class] as $changed) {
            $hooks->on($changed, fn (ContentSaved|ContentScheduled|ContentPublished|ContentUnpublished|ContentRestored $e) => $this->index->articleChanged($e->item));
        }

        $hooks->on(ContentTrashed::class, fn (ContentTrashed $e) => $this->index->articleChanged($e->item, trashed: true));
        $hooks->on(ContentDeleted::class, fn (ContentDeleted $e) => $this->index->forgetArticle($e->id));
    }

    public function jobs(): array
    {
        return [
            'set-featured' => new SetFeatured($this->index, $this->options, $this->content, $this->bodies, $this->writer, $this->jobs),
            'find-articles' => new FindArticles($this->index, $this->content, $this->jobs),
        ];
    }
}
