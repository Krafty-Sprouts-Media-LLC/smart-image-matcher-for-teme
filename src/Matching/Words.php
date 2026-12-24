<?php

/**
 * Turns text into the words that carry its meaning.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Matching;

final readonly class Words
{
    /** American to British. */
    private const array SPELLINGS = [
        'color' => 'colour',
        'gray' => 'grey',
        'center' => 'centre',
        'meter' => 'metre',
        'fiber' => 'fibre',
        'theater' => 'theatre',
        'organize' => 'organise',
        'recognize' => 'recognise',
        'realize' => 'realise',
        'analyze' => 'analyse',
        'paralyze' => 'paralyse',
        'catalog' => 'catalogue',
        'dialog' => 'dialogue',
        'traveler' => 'traveller',
        'canceled' => 'cancelled',
        'labeled' => 'labelled',
        'modeling' => 'modelling',
        'flavor' => 'flavour',
        'honor' => 'honour',
        'labor' => 'labour',
        'neighbor' => 'neighbour',
        'vigor' => 'vigour',
        'defense' => 'defence',
        'offense' => 'offence',
        'license' => 'licence',
        'practice' => 'practise',
        'aging' => 'ageing',
        'jewelry' => 'jewellery',
        'tire' => 'tyre',
        'plow' => 'plough',
    ];

    /** Singular to plural. */
    private const array IRREGULAR_PLURALS = [
        'child' => 'children',
        'person' => 'people',
        'man' => 'men',
        'woman' => 'women',
        'tooth' => 'teeth',
        'foot' => 'feet',
        'mouse' => 'mice',
        'goose' => 'geese',
        'ox' => 'oxen',
        'leaf' => 'leaves',
        'life' => 'lives',
        'knife' => 'knives',
        'wife' => 'wives',
        'half' => 'halves',
        'calf' => 'calves',
        'shelf' => 'shelves',
        'wolf' => 'wolves',
        'thief' => 'thieves',
        'loaf' => 'loaves',
        'deer' => 'deer',
        'sheep' => 'sheep',
        'fish' => 'fish',
        'species' => 'species',
        'series' => 'series',
        'hoof' => 'hooves',
        'elf' => 'elves',
        'scarf' => 'scarves',
    ];

    private const array STOP_WORDS = [
        'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for',
        'of', 'with', 'by', 'from', 'as', 'is', 'was', 'are', 'been', 'be',
        'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could',
        'should', 'may', 'might', 'can', 'this', 'that', 'these', 'those',
        'you', 'your', 'yours', 'own', 'it', 'its', 'they', 'their', 'them',
        'we', 'our', 'my', 'me', 'how', 'what', 'when', 'where', 'why',
        'which', 'who', 'whom', 'not', 'no', 'if', 'so', 'than', 'then',
        'into', 'about', 'also', 'just', 'very',
    ];

    /** @var array<string, string> plural to singular */
    private array $singulars;

    /** @var array<string, string> British to American */
    private array $american;

    /** @param  list<string>  $shortWords  words of one letter or two to keep */
    public function __construct(private array $shortWords = ['io'])
    {
        $this->singulars = array_flip(self::IRREGULAR_PLURALS);
        $this->american = array_flip(self::SPELLINGS);
    }

    /**
     * The words that carry the text's meaning, each in its one form: singular,
     * with American spelling. Two texts share a word when they share a term.
     *
     * @return list<string>
     */
    public function terms(string $text): array
    {
        $kept = array_filter(
            $this->split($text),
            fn (string $word): bool => (mb_strlen($word) > 1 || in_array($word, $this->shortWords, true))
                && ! in_array($word, self::STOP_WORDS, true),
        );

        return array_values(array_map($this->oneForm(...), $kept));
    }

    /**
     * Every word, common ones too, each in its one form.
     *
     * @return list<string>
     */
    public function all(string $text): array
    {
        return array_map($this->oneForm(...), $this->split($text));
    }

    private function oneForm(string $word): string
    {
        $singular = $this->singular($word);

        return $this->american[$singular] ?? $singular;
    }

    private function singular(string $word): string
    {
        if (isset($this->singulars[$word])) {
            return $this->singulars[$word];
        }

        if (preg_match('/(.{2,})ies$/', $word, $found) === 1) {
            return $found[1].'y';
        }

        if (preg_match('/(.+(?:ss|x|zz|ch|sh))es$/', $word, $found) === 1) {
            return $found[1];
        }

        if (preg_match('/(.{3,})s$/', $word, $found) === 1 && preg_match('/(?:ss|us|is)$/', $word) !== 1) {
            return $found[1];
        }

        return $word;
    }

    /** @return list<string> */
    private function split(string $text): array
    {
        $text = PlainText::of($text);
        $text = (string) preg_replace("/(?<=\\p{L})'s\\b|'/u", '', $text);
        $text = (string) preg_replace('/(?<=\p{L})\.(?=\p{L})/u', '', $text);

        return preg_split('/[^\p{L}\p{M}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
