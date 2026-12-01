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

namespace WSC\SuluFormAltchaBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Erweitert das SuluFormBundle um den Formular-Feldtyp "Altcha".
 */
final class WSCSuluFormAltchaBundle extends Bundle
{
    /**
     * Liefert das Wurzelverzeichnis des Bundles, damit config/, templates/,
     * translations/ und public/ neben src/ gefunden werden.
     */
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
