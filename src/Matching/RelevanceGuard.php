<?php

/**
 * Refuses pictures of another place, or that share no real topic with the heading.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class RelevanceGuard
{
    /** @var list<string> longest names first, so "west virginia" is found before "virginia" */
    private array $places;

    public function __construct(private Rules $rules, private Words $words)
    {
        $places = $rules->places;
        usort($places, static fn (string $one, string $other): int => substr_count($other, ' ') <=> substr_count($one, ' '));
        $this->places = $places;
    }

    /** @param  string  $articleText  the article's title and address */
    public function refuses(string $heading, string $articleText, LibraryImage $image): ?Refusal
    {
        $imageText = $this->textOf($image);
        $articlePlaces = $this->placesIn($heading.' '.$articleText);
        $imagePlaces = $this->placesIn($imageText);

        if ($articlePlaces !== [] && $imagePlaces !== [] && array_intersect($articlePlaces, $imagePlaces) === []) {
            return Refusal::AnotherPlace;
        }

        $topic = $this->topicOf($heading);

        return $topic !== [] && array_intersect($topic, $this->topicOf($imageText)) === [] ? Refusal::NoSharedTopic : null;
    }

    /**
     * The topic words a heading and a picture have in common.
     *
     * @return list<string>
     */
    public function shared(string $heading, LibraryImage $image): array
    {
        return array_values(array_unique(array_intersect($this->topicOf($heading), $this->topicOf($this->textOf($image)))));
    }

    /**
     * Whether a heading says enough for its words to decide.
     *
     * "Diet", "Laws" and "Texas" stand in articles about anything. A picture
     * fits such a heading when it is about nothing else, as raccoon.jpg is for
     * "Raccoon", or when it shares the article's own topic.
     *
     * @param  string  $articleText  the article's title and address
     */
    public function isCertain(string $heading, string $articleText, LibraryImage $image): bool
    {
        $topic = array_unique($this->topicOf($heading));

        if (count($topic) > 1) {
            return true;
        }

        $terms = $this->words->terms($heading);
        $aboutNothingElse = fn (string $text): bool => array_diff($terms, $this->words->terms($text)) === []
            && array_diff($this->topicOf($text), $topic) === [];

        return array_any([FileName::slug($image->filename), $image->title, $image->alt], $aboutNothingElse)
            || array_intersect(array_diff($this->topicOf($articleText), $topic), $this->topicOf($this->textOf($image))) !== [];
    }

    /** Whether a heading is only places and common words, such as "State Laws". */
    public function hasNoTopic(string $heading): bool
    {
        return $this->topicOf($heading) === [];
    }

    private function textOf(LibraryImage $image): string
    {
        return FileName::slug($image->filename).' '.$image->title.' '.$image->alt;
    }

    /** @return list<string> */
    private function placesIn(string $text): array
    {
        $text = $this->pad($text);
        $found = [];

        foreach ($this->places as $place) {
            if (str_contains($text, " {$place} ")) {
                $found[] = $place;
                $text = str_replace(" {$place} ", ' ', $text);
            }
        }

        return $found;
    }

    /** @return list<string> */
    private function topicOf(string $text): array
    {
        $text = $this->pad($text);

        foreach ($this->places as $place) {
            $text = str_replace(" {$place} ", ' ', $text);
        }

        return array_values(array_diff($this->words->terms($text), $this->rules->genericWords));
    }

    private function pad(string $text): string
    {
        return ' '.trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', PlainText::of($text))).' ';
    }
}
