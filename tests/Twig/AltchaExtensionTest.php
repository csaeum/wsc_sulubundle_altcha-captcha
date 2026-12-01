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

namespace WSC\SuluFormAltchaBundle\Tests\Twig;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WSC\SuluFormAltchaBundle\Twig\AltchaExtension;

final class AltchaExtensionTest extends TestCase
{
    #[DataProvider('locales')]
    public function testMapsLocaleToAnAvailableWidgetLanguage(string $locale, string $expected): void
    {
        self::assertSame($expected, (new AltchaExtension())->language($locale));
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function locales(): iterable
    {
        yield ['de', 'de'];
        yield ['de_at', 'de'];
        yield ['de-CH', 'de'];
        yield ['en_gb', 'en'];
        yield ['fr', 'fr-fr'];
        yield ['fr_ca', 'fr-ca'];
        yield ['es', 'es-es'];
        yield ['pt_br', 'pt-br'];
        yield ['pt', 'pt-pt'];
        yield ['zh', 'zh-cn'];
        yield ['no', 'nb'];
        yield ['xx', 'en'];
        yield ['', 'en'];
        yield ['../de', 'en'];
    }

    public function testDefaultWidgetAttributesKeepTheWidgetDefaults(): void
    {
        self::assertSame(['auto' => 'off'], (new AltchaExtension())->widgetAttributes());
    }

    public function testWidgetAttributesContainConfiguredOptions(): void
    {
        $attributes = (new AltchaExtension('onsubmit', true, true))->widgetAttributes();

        self::assertSame('onsubmit', $attributes['auto']);
        self::assertSame(
            ['hideLogo' => true, 'hideFooter' => true],
            json_decode($attributes['configuration'], true, 512, \JSON_THROW_ON_ERROR)
        );
    }

    public function testWidgetAttributesOnlyHideWhatIsConfigured(): void
    {
        $attributes = (new AltchaExtension('off', false, true))->widgetAttributes();

        self::assertSame(
            ['hideFooter' => true],
            json_decode($attributes['configuration'], true, 512, \JSON_THROW_ON_ERROR)
        );
    }

    public function testRejectsUnknownAutoMode(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AltchaExtension('always');
    }

    public function testAssetsReferencedByTheThemeExist(): void
    {
        $root = \dirname(__DIR__, 2);
        $theme = (string) file_get_contents($root . '/templates/form/altcha_theme.html.twig');

        // No array offsets: the inferred type of preg_match() groups differs between PHPStan versions.
        $directory = (string) preg_replace("#\\A.*'bundles/wscsuluformaltcha/(altcha-[0-9.]+/)'.*\\z#s", '$1', $theme);
        self::assertMatchesRegularExpression('#\\Aaltcha-[0-9.]+/\\z#', $directory);

        foreach (['altcha.css', 'altcha.min.js', 'pbkdf2.worker.js', 'wsc-altcha.js', 'i18n/de.js', 'LICENSE.txt'] as $file) {
            self::assertFileExists($root . '/public/' . $directory . $file);
        }

        self::assertDirectoryExists(AltchaExtension::I18N_DIRECTORY);
    }
}
