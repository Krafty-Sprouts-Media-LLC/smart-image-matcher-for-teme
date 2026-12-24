<?php

/**
 * A line a person reads, in the site's language.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher;

final readonly class Say
{
    /** @param  array<string, int|string>  $with */
    public static function it(string $line, array $with = []): string
    {
        $said = __($line, $with);

        return is_string($said) ? $said : $line;
    }
}
