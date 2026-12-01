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

namespace WSC\SuluFormAltchaBundle\Service;

/**
 * Kennzeichnet eine kryptografisch gültige und noch nicht abgelaufene Lösung.
 */
final class VerifiedSolution
{
    public function __construct(
        public readonly string $signature,
        public readonly int $expiresAt,
    ) {
    }
}
