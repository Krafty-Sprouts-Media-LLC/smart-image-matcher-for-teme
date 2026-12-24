<?php

/**
 * Finds articles written before the plugin was turned on, or brought by an import.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Jobs;

use KraftySprouts\SmartImageMatcher\Say;
use KraftySprouts\SmartImageMatcher\Storage\Index;
use Teme\Contracts\Content\ContentReader;
use Teme\Contracts\Content\ItemQuery;
use Teme\Contracts\Content\QueuedItem;
use Teme\Contracts\Content\QueueQuery;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;
use Teme\Contracts\Jobs\Jobs;

final readonly class FindArticles implements JobHandler
{
    /** Pages of 200 in one run; the next run reads on. */
    private const int PAGES = 10;

    public function __construct(private Index $index, private ContentReader $content, private Jobs $jobs) {}

    public function handle(JobContext $context): void
    {
        $waiting = ($context->payload()['waiting'] ?? false) === true;
        $after = $context->payload()['after'] ?? null;
        $after = is_string($after) ? $after : null;
        $found = 0;

        for ($page = 1; $page <= self::PAGES; $page++) {
            if ($waiting) {
                $answer = $this->content->queue(new QueueQuery(after: $after, limit: 200), $context->personId());
                $items = array_map(static fn (QueuedItem $queued) => $queued->item, $answer->items);
            } else {
                $answer = $this->content->published(new ItemQuery(after: $after, limit: 200));
                $items = $answer->items;
            }

            $found += $this->index->addArticles($items);
            $after = $answer->next;
            $context->progress($page, self::PAGES, Say::it('Looking for articles.'));

            if ($after === null && $waiting) {
                $context->summary(Say::it('Looked at every article.'));

                return;
            }

            // Published ones first, then those not published yet.
            $waiting = $waiting || $after === null;
        }

        $this->jobs->queue('find-articles', ['waiting' => $waiting, 'after' => $after]);
        $context->summary(Say::it('Found :count more articles, and goes on.', ['count' => $found]));
    }
}
