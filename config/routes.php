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

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use WSC\SuluFormAltchaBundle\Controller\ChallengeController;

return static function (RoutingConfigurator $routes): void {
    $routes->add('wsc_altcha_challenge', '/altcha/challenge')
        ->controller(ChallengeController::class)
        ->methods(['GET']);
};
