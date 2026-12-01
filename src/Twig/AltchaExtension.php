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

    public function getFunctions(): array
    {
        return [new TwigFunction('wsc_altcha_language', $this->language(...))];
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
