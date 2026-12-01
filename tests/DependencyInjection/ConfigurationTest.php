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

namespace WSC\SuluFormAltchaBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use WSC\SuluFormAltchaBundle\DependencyInjection\Configuration;

final class ConfigurationTest extends TestCase
{
    public function testWidgetDefaultsKeepTheWidgetDefaults(): void
    {
        $config = $this->process(['hmac_key' => 'k']);

        self::assertSame(['auto' => 'off', 'hide_logo' => false, 'hide_footer' => false], $config['widget']);
    }

    public function testWidgetOptionsCanBeConfigured(): void
    {
        $config = $this->process([
            'hmac_key' => 'k',
            'widget' => ['auto' => 'onsubmit', 'hide_logo' => true, 'hide_footer' => true],
        ]);

        self::assertSame(['auto' => 'onsubmit', 'hide_logo' => true, 'hide_footer' => true], $config['widget']);
    }

    public function testSubmitRateLimitIsOffByDefaultWithTwoAttemptsPerMinute(): void
    {
        $config = $this->process(['hmac_key' => 'k']);

        self::assertSame(
            ['enabled' => false, 'limit' => 2, 'interval_minutes' => 1],
            $config['submit_rate_limit'],
        );
    }

    public function testSubmitRateLimitCanBeConfigured(): void
    {
        $config = $this->process([
            'hmac_key' => 'k',
            'submit_rate_limit' => ['enabled' => true, 'limit' => 5, 'interval_minutes' => 10],
        ]);

        self::assertSame(
            ['enabled' => true, 'limit' => 5, 'interval_minutes' => 10],
            $config['submit_rate_limit'],
        );
    }

    public function testRejectsSubmitRateLimitBelowOne(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process(['hmac_key' => 'k', 'submit_rate_limit' => ['limit' => 0]]);
    }

    public function testRejectsUnknownAutoMode(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process(['hmac_key' => 'k', 'widget' => ['auto' => 'always']]);
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function process(array $config): array
    {
        return (new Processor())->processConfiguration(new Configuration(), [$config]);
    }
}
