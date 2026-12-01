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
}
