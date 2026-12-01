<?php

/*
 * This file is part of WSC Sulu Form Altcha Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

declare(strict_types=1);

// The bundle can be tested standalone or with the autoloader of a host project.
$autoload = getenv('WSC_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php';

/** @var \Composer\Autoload\ClassLoader $loader */
$loader = require $autoload;
$loader->addPsr4('WSC\\SuluFormAltchaBundle\\Tests\\', __DIR__);
