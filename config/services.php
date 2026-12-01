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

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use WSC\SuluFormAltchaBundle\Controller\ChallengeController;
use WSC\SuluFormAltchaBundle\Dynamic\AltchaFieldType;
use WSC\SuluFormAltchaBundle\Service\AltchaService;
use WSC\SuluFormAltchaBundle\Service\SubmitRateLimiter;
use WSC\SuluFormAltchaBundle\Twig\AltchaExtension;
use WSC\SuluFormAltchaBundle\Validator\AltchaValidValidator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(AltchaService::class)
        ->args([
            param('wsc_sulu_form_altcha.hmac_key'),
            param('wsc_sulu_form_altcha.algorithm'),
            param('wsc_sulu_form_altcha.cost'),
            param('wsc_sulu_form_altcha.expires'),
        ]);

    $services->set(ChallengeController::class)
        ->args([
            service(AltchaService::class),
            service('limiter.wsc_altcha_challenge'),
        ])
        ->tag('controller.service_arguments');

    $services->set(SubmitRateLimiter::class)
        ->args([
            service('wsc_sulu_form_altcha.replay_cache'),
            service('lock.factory'),
            service('request_stack'),
            param('wsc_sulu_form_altcha.submit_rate_limit.enabled'),
            param('wsc_sulu_form_altcha.submit_rate_limit.limit'),
            param('wsc_sulu_form_altcha.submit_rate_limit.interval_minutes'),
        ]);

    $services->set(AltchaValidValidator::class)
        ->args([
            service(AltchaService::class),
            service('wsc_sulu_form_altcha.replay_cache'),
            service('lock.factory'),
            service(SubmitRateLimiter::class),
        ])
        ->tag('validator.constraint_validator');

    $services->set(AltchaFieldType::class)
        ->tag('sulu_form.dynamic.type', ['alias' => 'altcha']);

    $services->set(AltchaExtension::class)
        ->args([
            param('wsc_sulu_form_altcha.widget.auto'),
            param('wsc_sulu_form_altcha.widget.hide_logo'),
            param('wsc_sulu_form_altcha.widget.hide_footer'),
        ])
        ->tag('twig.extension');
};
