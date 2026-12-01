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

namespace WSC\SuluFormAltchaBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use WSC\SuluFormAltchaBundle\DependencyInjection\Configuration;

/**
 * Stellt dem Form-Theme die zur Sulu-Locale passende Sprache des Widgets bereit.
 */
final class AltchaExtension extends AbstractExtension
{
    public const I18N_DIRECTORY = __DIR__ . '/../../public/altcha-3.6.0/i18n';

    private const DEFAULT_VARIANTS = [
        'es' => 'es-es',
        'fr' => 'fr-fr',
        'no' => 'nb',
        'pt' => 'pt-pt',
        'zh' => 'zh-cn',
    ];

    public function __construct(
        private readonly string $auto = 'off',
        private readonly bool $hideLogo = false,
        private readonly bool $hideFooter = false,
    ) {
        if (!\in_array($auto, Configuration::AUTO_MODES, true)) {
            throw new \InvalidArgumentException(sprintf('Unknown auto mode "%s".', $auto));
        }
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('wsc_altcha_language', $this->language(...)),
            new TwigFunction('wsc_altcha_widget_attributes', $this->widgetAttributes(...)),
        ];
    }

    /**
     * @return array<string, string> HTML-Attribute des Widgets, abgeleitet aus der Bundle-Konfiguration
     */
    public function widgetAttributes(): array
    {
        $attributes = ['auto' => $this->auto];

        $options = array_filter(['hideLogo' => $this->hideLogo, 'hideFooter' => $this->hideFooter]);

        if ([] !== $options) {
            $attributes['configuration'] = json_encode($options, \JSON_THROW_ON_ERROR);
        }

        return $attributes;
    }

    /**
     * @return string Sprachcode, für den eine lokale Sprachdatei existiert
     */
    public function language(string $locale): string
    {
        $locale = strtolower(str_replace('_', '-', $locale));

        // The locale becomes part of a file path, so only accept the expected format.
        if (1 !== preg_match('/\A[a-z]{2}(-[a-z0-9]{2,3})?\z/', $locale)) {
            return 'en';
        }

        $primary = substr($locale, 0, 2);

        foreach ([$locale, self::DEFAULT_VARIANTS[$primary] ?? $primary] as $candidate) {
            if (is_file(self::I18N_DIRECTORY . '/' . $candidate . '.js')) {
                return $candidate;
            }
        }

        return 'en';
    }
}
