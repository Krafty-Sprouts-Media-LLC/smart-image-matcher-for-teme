<?php

/**
 * The site's choices, as an administrator saved them.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

namespace KraftySprouts\SmartImageMatcher;

use KraftySprouts\SmartImageMatcher\Matching\Rules;
use Teme\Contracts\Settings\SettingsReader;

final readonly class Options
{
    private const string GROUP = 'plugin.smart-image-matcher';

    public function __construct(private SettingsReader $settings) {}

    /** @return list<string> content-type keys */
    public function types(): array
    {
        return $this->settings->stringList(self::GROUP, 'types');
    }

    /** Whether a published article's new picture goes live at once. */
    public function publishes(): bool
    {
        return $this->settings->bool(self::GROUP, 'publish');
    }

    public function rules(): Rules
    {
        $lines = preg_split('/\R/', $this->settings->string(self::GROUP, 'never_use')) ?: [];

        return new Rules(neverUse: array_values(array_filter(array_map(trim(...), $lines))));
    }
}
