<?php

/**
 * An article's body, as the document Teme's editor stores.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class ArticleBody
{
    /** @param  array<string, mixed>  $document  a Tiptap document */
    public function __construct(private array $document) {}

    /** @return list<Heading> */
    public function headings(): array
    {
        $headings = [];
        $seen = [];

        foreach ($this->nodes($this->document) as [$node, $next]) {
            $text = $node['type'] === 'heading' ? trim((string) preg_replace('/\s+/u', ' ', $this->text($node))) : '';

            if ($text === '') {
                continue;
            }

            $level = (int) ($node['attrs']['level'] ?? 2);
            $same = $level.':'.mb_strtolower($text);
            $seen[$same] = ($seen[$same] ?? -1) + 1;
            $headings[] = new Heading($level, $text, $seen[$same], $this->isPicture($next));
        }

        return $headings;
    }

    /**
     * The headings that should get a picture, by the site's choice.
     *
     * @return list<Heading>
     */
    public function headingsToMatch(Rules $rules, Words $words): array
    {
        $kept = [];
        $above = [];

        foreach ($this->headings() as $heading) {
            if ($heading->level < 2) {
                continue;
            }

            if ($heading->level === 2) {
                $above = $words->terms($heading->subject());
            } elseif ($rules->headings === HeadingChoice::MainOnly) {
                continue;
            } elseif ($rules->headings === HeadingChoice::Smart && $this->overlap($above, $words->terms($heading->subject())) >= $rules->overlap) {
                continue;
            }

            $kept[] = $heading;
        }

        return $kept;
    }

    /**
     * The library pictures the body shows, each once.
     *
     * @return list<string>
     */
    public function pictureIds(): array
    {
        return array_values(array_unique($this->mediaIds($this->document)));
    }

    /**
     * Teme names a library picture "mediaId", or "mediaIds" for several, in every
     * card that has one: images, galleries, steps and imported content.
     *
     * @param  array<array-key, mixed>  $part
     *
     * @return list<string>
     */
    private function mediaIds(array $part): array
    {
        $ids = [];

        foreach ($part as $key => $value) {
            if ($key === 'mediaId' || $key === 'mediaIds') {
                array_push($ids, ...array_filter(array_values((array) $value), is_string(...)));
            } elseif (is_array($value)) {
                array_push($ids, ...$this->mediaIds($value));
            }
        }

        return $ids;
    }

    /** @param  array<string, mixed>|null  $node */
    private function isPicture(?array $node): bool
    {
        return $node !== null && in_array($node['type'] ?? '', ['image', 'gallery', 'imported'], true)
            && ($node['type'] !== 'imported' || $this->mediaIds($node) !== []);
    }

    /**
     * Every node in reading order, each with the one after it in the same block.
     *
     * @param  array<string, mixed>  $parent
     *
     * @return iterable<array{array<string, mixed>, array<string, mixed>|null}>
     */
    private function nodes(array $parent): iterable
    {
        $children = is_array($parent['content'] ?? null) ? array_values($parent['content']) : [];

        foreach ($children as $at => $node) {
            if (! is_array($node) || ! is_string($node['type'] ?? null)) {
                continue;
            }

            $next = $children[$at + 1] ?? null;

            yield [$node, is_array($next) ? $next : null];
            yield from $this->nodes($node);
        }
    }

    /** @param  array<string, mixed>  $node */
    private function text(array $node): string
    {
        $text = '';

        foreach ($this->nodes($node) as [$inside]) {
            $text .= match (true) {
                $inside['type'] === 'hardBreak' => ' ',
                is_string($inside['text'] ?? null) => $inside['text'],
                default => '',
            };
        }

        return $text;
    }

    /**
     * How much of two sets of words is shared, in percent.
     *
     * @param  list<string>  $one
     * @param  list<string>  $other
     */
    private function overlap(array $one, array $other): float
    {
        $all = count(array_unique([...$one, ...$other]));

        return $one === [] || $other === [] ? 0.0 : count(array_intersect($one, $other)) / $all * 100;
    }
}
