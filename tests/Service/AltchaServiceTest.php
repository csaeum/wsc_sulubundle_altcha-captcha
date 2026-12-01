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

namespace WSC\SuluFormAltchaBundle\Tests\Service;

use PHPUnit\Framework\TestCase;
use WSC\SuluFormAltchaBundle\Tests\Support\PayloadFactory;

final class AltchaServiceTest extends TestCase
{
    public function testEmptyKeyIsAConfigurationErrorWhenCreating(): void
    {
        $this->expectException(\LogicException::class);

        PayloadFactory::service('')->createChallenge();
    }

    public function testEmptyKeyIsAConfigurationErrorWhenVerifying(): void
    {
        $this->expectException(\LogicException::class);

        PayloadFactory::service('  ')->verify('anything');
    }

    public function testVerifiedSolutionExposesSignatureAndExpiry(): void
    {
        $payload = PayloadFactory::solve();

        $solution = PayloadFactory::service()->verify(PayloadFactory::encode($payload));

        self::assertNotNull($solution);
        self::assertSame($payload['challenge']['signature'], $solution->signature);
        self::assertSame($payload['challenge']['parameters']['expiresAt'], $solution->expiresAt);
    }
}
