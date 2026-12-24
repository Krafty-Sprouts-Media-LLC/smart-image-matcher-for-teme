<?php

/**
 * Builds the documents Teme's editor stores, for tests.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher\Tests\Support;

use KraftySprouts\SmartImageMatcher\Matching\ArticleBody;

final readonly class Doc
{
    /** @param  array<string, mixed>  ...$nodes */
    public static function body(array ...$nodes): ArticleBody
    {
        return new ArticleBody(['type' => 'doc', 'content' => array_values($nodes)]);
    }

    /** @return array<string, mixed> */
    public static function heading(string $text, int $level = 2): array
    {
        return ['type' => 'heading', 'attrs' => ['level' => $level], 'content' => $text === '' ? [] : [['type' => 'text', 'text' => $text]]];
    }

    /** @return array<string, mixed> */
    public static function paragraph(string $text): array
    {
        return ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
    }

    /** @return array<string, mixed> */
    public static function picture(string $mediaId): array
    {
        return ['type' => 'image', 'attrs' => ['id' => str_repeat('A', 26), 'mediaId' => $mediaId]];
    }

    /** @return array<string, mixed> */
    public static function gallery(string ...$mediaIds): array
    {
        return ['type' => 'gallery', 'attrs' => ['id' => str_repeat('B', 26), 'mediaIds' => array_values($mediaIds)]];
    }
}
