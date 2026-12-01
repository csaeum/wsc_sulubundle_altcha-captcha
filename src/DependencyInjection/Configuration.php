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

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Definiert die Konfigurationsoptionen unter "wsc_sulu_form_altcha".
 */
final class Configuration implements ConfigurationInterface
{
    public const AUTO_MODES = ['off', 'onload', 'onfocus', 'onsubmit'];

    public const ALGORITHMS = ['PBKDF2/SHA-256', 'PBKDF2/SHA-384', 'PBKDF2/SHA-512'];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wsc_sulu_form_altcha');

        $treeBuilder->getRootNode()
            ->children()
                // No cannotBeEmpty(): Symfony rejects env placeholders on such nodes.
                // The runtime value has to be checked by the consuming service.
                ->scalarNode('hmac_key')
                    ->isRequired()
                    ->info('Secret used to sign challenges, e.g. "%env(ALTCHA_HMAC_KEY)%".')
                ->end()
                ->enumNode('algorithm')
                    ->values(self::ALGORITHMS)
                    ->defaultValue('PBKDF2/SHA-256')
                    ->info('Key derivation algorithm of the proof of work.')
                ->end()
                ->integerNode('cost')
                    ->min(1)
                    ->defaultValue(5000)
                    ->info('Key derivation iterations per attempt. Higher values make solving slower.')
                ->end()
                ->integerNode('expires')
                    ->min(1)
                    ->defaultValue(600)
                    ->info('Lifetime of a challenge in seconds.')
                ->end()
                ->scalarNode('replay_cache_pool')
                    ->cannotBeEmpty()
                    ->defaultValue('cache.app')
                    ->info('Service ID of a PSR-6 cache pool shared by all PHP workers.')
                ->end()
                ->arrayNode('submit_rate_limit')
                    ->addDefaultsIfNotSet()
                    ->info('Limits how often a client can submit a form. Can be overridden per form in the admin.')
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultFalse()
                            ->info('Activates the limit for all forms without an own setting.')
                        ->end()
                        ->integerNode('limit')
                            ->min(1)
                            ->defaultValue(2)
                            ->info('Submit attempts per client IP and interval.')
                        ->end()
                        ->integerNode('interval_minutes')
                            ->min(1)
                            ->defaultValue(1)
                            ->info('Length of the interval in minutes.')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('widget')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode('auto')
                            ->values(self::AUTO_MODES)
                            ->defaultValue('off')
                            ->info('When the widget starts solving: off (click on the checkbox), onload, onfocus or onsubmit.')
                        ->end()
                        ->booleanNode('hide_logo')
                            ->defaultFalse()
                            ->info('Hide the ALTCHA logo in the widget.')
                        ->end()
                        ->booleanNode('hide_footer')
                            ->defaultFalse()
                            ->info('Hide the footer with the link to altcha.org.')
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
