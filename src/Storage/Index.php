<?php

/**
 * The plugin's own record of pictures and articles. The only class that uses the database.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Storage;

use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use KraftySprouts\SmartImageMatcher\Matching\Article;
use KraftySprouts\SmartImageMatcher\Matching\FileName;
use KraftySprouts\SmartImageMatcher\Matching\LibraryImage;
use Teme\Contracts\Content\ItemRef;
use Teme\Contracts\Content\ItemSnapshot;
use Teme\Contracts\Media\MediaRef;

/**
 * Pictures are known only from the moment the plugin is turned on: Teme gives a
 * plugin no way to list the files already in the library
 * (https://github.com/temecms/teme/issues/1411). Don't work around it.
 */
final readonly class Index
{
    /** Stands for a featured image that isn't in the library yet. */
    private const string OUTSIDE = 'outside';

    public function keepPicture(MediaRef $media): void
    {
        if ($media->kind !== 'image') {
            return;
        }

        $series = FileName::withoutYears(FileName::slug($media->filename));

        $this->pictures()->upsert([
            'id' => $media->id,
            'filename' => $media->filename,
            'series' => $series,
            'name' => FileName::withoutYears(FileName::withoutCopyNumber($series)),
            'added_at' => now(),
            'trashed' => false,
        ], 'id');
    }

    /** Only a picture known already: a restored one may be older than the plugin. */
    public function trashPicture(string $id, bool $trashed = true): void
    {
        $this->pictures()->where('id', $id)->update(['trashed' => $trashed]);
    }

    public function forgetPicture(string $id): void
    {
        $this->pictures()->where('id', $id)->delete();
    }

    /** An article changed, so what is known of it is read again. */
    public function articleChanged(ItemRef $item, bool $trashed = false): void
    {
        $this->articles()->upsert(
            [['id' => $item->id, 'type' => $item->type, 'changed_at' => now(), 'tried_at' => null, 'unread' => true, 'trashed' => $trashed]],
            'id',
        );
    }

    public function forgetArticle(string $id): void
    {
        $this->articles()->where('id', $id)->delete();
    }

    /**
     * Articles written before the plugin was turned on, or by an import.
     *
     * @param  list<ItemRef>  $items
     */
    public function addArticles(array $items): int
    {
        return $this->articles()->insertOrIgnore(array_map(
            static fn (ItemRef $item): array => ['id' => $item->id, 'type' => $item->type, 'changed_at' => now()->subDay()],
            $items,
        ));
    }

    /** @return list<string> IDs */
    public function unread(int $limit): array
    {
        return array_values($this->articles()->where('unread', true)->where('trashed', false)->orderBy('id')->limit($limit)->pluck('id')->all());
    }

    /** Keeps what a draft says of its article, or that it couldn't be read. */
    public function read(string $id, ?ItemSnapshot $draft): void
    {
        // Teme gives a library picture's ID, or the address of one still being imported.
        $featured = $draft->fields['featured_image'] ?? null;
        $featuredId = is_array($featured) ? ($featured['id'] ?? self::OUTSIDE) : null;

        $this->articles()->where('id', $id)->update([
            'slug' => $draft->slug ?? '',
            'name' => $draft === null ? '' : FileName::withoutYears(FileName::address($draft->slug)),
            'featured_image_id' => is_string($featuredId) ? $featuredId : null,
            'translation_ids' => json_encode(array_map(static fn (ItemRef $item): string => $item->id, $draft->translations ?? [])),
            'unread' => false,
        ]);
    }

    /**
     * Articles with no featured image and a picture of their name not tried yet,
     * where neither has been touched since a moment.
     *
     * @param  list<string>  $types
     *
     * @return list<string> IDs
     */
    public function due(array $types, DateTimeImmutable $before, int $limit): array
    {
        $ids = $this->articles('a')
            ->where('a.unread', false)->where('a.trashed', false)
            ->whereNull('a.featured_image_id')->where('a.name', '<>', '')
            ->whereIn('a.type', $types)->where('a.changed_at', '<=', $before)
            ->whereExists(fn (Builder $picture) => $picture->from('smart_image_matcher_pictures as p')
                ->where('p.trashed', false)->where('p.added_at', '<=', $before)
                ->where(fn (Builder $name) => $name->whereColumn('p.series', 'a.name')->orWhereColumn('p.name', 'a.name'))
                ->where(fn (Builder $tried) => $tried->whereNull('a.tried_at')->orWhereColumn('p.added_at', '>', 'a.tried_at')))
            ->orderBy('a.id')->limit($limit)->pluck('a.id')->all();

        return array_values($ids);
    }

    /** Pictures up to this moment have been tried for the article. */
    public function tried(string $id, DateTimeImmutable $before): void
    {
        $this->articles()->where('id', $id)->update(['tried_at' => $before]);
    }

    /**
     * Pictures of an article's name, newest first, without those set on it before.
     *
     * @return list<LibraryImage>
     */
    public function picturesFor(string $articleId, string $slug, DateTimeImmutable $before): array
    {
        $name = FileName::withoutYears(FileName::address($slug));
        $given = (array) json_decode((string) $this->articles()->where('id', $articleId)->value('given_ids'), true);

        return array_values($this->pictures()
            ->where('trashed', false)->where('added_at', '<=', $before)->whereNotIn('id', $given)
            ->where(fn (Builder $either) => $either->where('series', $name)->orWhere('name', $name))
            ->orderByDesc('added_at')->orderBy('id')->limit(20)->get()
            ->map(static fn (object $row): LibraryImage => new LibraryImage($row->id, $row->filename))->all());
    }

    /**
     * Articles that have this picture as their featured image, or its name.
     *
     * @return list<Article>
     */
    public function articlesFor(LibraryImage $image): array
    {
        $series = FileName::withoutYears(FileName::slug($image->filename));

        return array_values($this->articles()->where('trashed', false)
            ->where(fn (Builder $either) => $either->where('featured_image_id', $image->id)->orWhere('name', $series))
            ->limit(200)->get()
            ->map(static fn (object $row): Article => new Article(
                $row->id, $row->slug, '', featuredImageId: $row->featured_image_id,
                translationIds: array_values((array) json_decode($row->translation_ids, true)),
            ))->all());
    }

    /** Remembers a picture set on an article, so it is never set there again. */
    public function given(string $articleId, string $imageId): void
    {
        $given = (array) json_decode((string) $this->articles()->where('id', $articleId)->value('given_ids'), true);

        $this->articles()->where('id', $articleId)->update(['given_ids' => json_encode(array_values(array_unique([...$given, $imageId])))]);
    }

    private function pictures(): Builder
    {
        return DB::table('smart_image_matcher_pictures');
    }

    private function articles(string $as = 'smart_image_matcher_articles'): Builder
    {
        return DB::table('smart_image_matcher_articles', $as);
    }
}
