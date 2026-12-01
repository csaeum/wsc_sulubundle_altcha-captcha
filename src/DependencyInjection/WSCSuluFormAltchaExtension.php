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

namespace WSC\SuluFormAltchaBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

/**
 * Lädt die Services des Bundles und stellt die Konfiguration bereit.
 */
final class WSCSuluFormAltchaExtension extends Extension implements PrependExtensionInterface
{
    /**
     * Legt den Rate-Limiter der Challenge-Route an. Das Projekt kann die Werte unter
     * "framework.rate_limiter.limiters.wsc_altcha_challenge" überschreiben.
     */
    public function prepend(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('framework', [
            'rate_limiter' => [
                'wsc_altcha_challenge' => [
                    'policy' => 'sliding_window',
                    'limit' => 30,
                    'interval' => '1 minute',
                ],
            ],
        ]);
    }

    /**
     * @param array<array<string, mixed>> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter('wsc_sulu_form_altcha.hmac_key', $config['hmac_key']);
        $container->setParameter('wsc_sulu_form_altcha.algorithm', $config['algorithm']);
        $container->setParameter('wsc_sulu_form_altcha.cost', $config['cost']);
        $container->setParameter('wsc_sulu_form_altcha.expires', $config['expires']);
        $container->setParameter('wsc_sulu_form_altcha.widget.auto', $config['widget']['auto']);
        $container->setParameter('wsc_sulu_form_altcha.widget.hide_logo', $config['widget']['hide_logo']);
        $container->setParameter('wsc_sulu_form_altcha.widget.hide_footer', $config['widget']['hide_footer']);
        $container->setParameter('wsc_sulu_form_altcha.submit_rate_limit.enabled', $config['submit_rate_limit']['enabled']);
        $container->setParameter('wsc_sulu_form_altcha.submit_rate_limit.limit', $config['submit_rate_limit']['limit']);
        $container->setParameter('wsc_sulu_form_altcha.submit_rate_limit.interval_minutes', $config['submit_rate_limit']['interval_minutes']);
        $container->setAlias('wsc_sulu_form_altcha.replay_cache', $config['replay_cache_pool']);

        $loader = new PhpFileLoader($container, new FileLocator(\dirname(__DIR__, 2) . '/config'));
        $loader->load('services.php');
    }
}
