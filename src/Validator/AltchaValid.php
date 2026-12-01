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

namespace WSC\SuluFormAltchaBundle\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * Verlangt eine gültige, nicht abgelaufene und noch nicht verwendete Altcha-Lösung.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class AltchaValid extends Constraint
{
    public string $message = 'wsc_altcha.invalid';

    public string $rateLimitMessage = 'wsc_altcha.rate_limited';

    /**
     * @param int|null    $attempts Absendeversuche pro Zeitfenster, null = Standard der Konfiguration, 0 = aus
     * @param int|null    $minutes  Länge des Zeitfensters in Minuten, null = Standard der Konfiguration
     * @param string      $scope    Kennung des Formulars für den Zähler
     * @param string[]|null $groups
     */
    public function __construct(
        public ?int $attempts = null,
        public ?int $minutes = null,
        public string $scope = 'default',
        ?array $groups = null,
        mixed $payload = null,
    ) {
        // Named arguments: the signature of the parent constructor differs between Symfony 7.4 and 8.
        parent::__construct(groups: $groups, payload: $payload);
    }
}
