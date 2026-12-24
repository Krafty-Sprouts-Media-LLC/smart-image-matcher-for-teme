<?php

/**
 * Loads Teme's Composer classes and this package's own. It starts no site and opens no database.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use Composer\Autoload\ClassLoader;

$teme = getenv('TEME_PATH') ?: dirname(__DIR__, 4);

/** @var ClassLoader $loader */
$loader = require $teme.'/vendor/autoload.php';
$loader->addPsr4('KraftySprouts\\SmartImageMatcher\\Tests\\', __DIR__.'/');
$loader->addPsr4('KraftySprouts\\SmartImageMatcher\\', dirname(__DIR__).'/src/');
