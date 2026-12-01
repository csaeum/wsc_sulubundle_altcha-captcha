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
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use WSC\SuluFormAltchaBundle\Service\SubmitRateLimiter;

final class SubmitRateLimiterTest extends TestCase
{
    private RequestStack $requests;

    protected function setUp(): void
    {
        $this->requests = new RequestStack();
        $this->fromIp('192.0.2.1');
    }

    public function testIsInactiveByDefault(): void
    {
        $limiter = $this->limiter(enabled: false);

        for ($i = 0; $i < 20; ++$i) {
            self::assertTrue($limiter->accept('form', null, null));
        }
    }

    public function testRejectsAttemptsOverTheConfiguredLimit(): void
    {
        $limiter = $this->limiter(enabled: true, limit: 2);

        self::assertTrue($limiter->accept('form', null, null));
        self::assertTrue($limiter->accept('form', null, null));
        self::assertFalse($limiter->accept('form', null, null));
    }

    public function testEveryFormHasItsOwnCounter(): void
    {
        $limiter = $this->limiter(enabled: true, limit: 1);

        self::assertTrue($limiter->accept('contact', null, null));
        self::assertFalse($limiter->accept('contact', null, null));
        self::assertTrue($limiter->accept('newsletter', null, null));
    }

    public function testEveryClientHasItsOwnCounter(): void
    {
        $limiter = $this->limiter(enabled: true, limit: 1);

        self::assertTrue($limiter->accept('form', null, null));
        self::assertFalse($limiter->accept('form', null, null));

        $this->fromIp('192.0.2.2');

        self::assertTrue($limiter->accept('form', null, null));
    }

    public function testFormSettingOverridesTheDefaultLimit(): void
    {
        $limiter = $this->limiter(enabled: true, limit: 5);

        self::assertTrue($limiter->accept('form', 1, null));
        self::assertFalse($limiter->accept('form', 1, null));
    }

    public function testFormSettingActivatesTheLimitWhenItIsOffByDefault(): void
    {
        $limiter = $this->limiter(enabled: false);

        self::assertTrue($limiter->accept('form', 1, 1));
        self::assertFalse($limiter->accept('form', 1, 1));
    }

    public function testZeroDisablesTheLimitForOneForm(): void
    {
        $limiter = $this->limiter(enabled: true, limit: 1);

        for ($i = 0; $i < 5; ++$i) {
            self::assertTrue($limiter->accept('form', 0, null));
        }
    }

    public function testNegativeFormSettingDisablesTheLimit(): void
    {
        $limiter = $this->limiter(enabled: true, limit: 1);

        self::assertTrue($limiter->accept('form', -3, null));
        self::assertTrue($limiter->accept('form', -3, null));
    }

    public function testInvalidMinutesFallBackToTheDefault(): void
    {
        $limiter = $this->limiter(enabled: true, limit: 1);

        self::assertTrue($limiter->accept('form', null, 0));
        self::assertFalse($limiter->accept('form', null, 0));
    }

    public function testWorksWithoutARequest(): void
    {
        $limiter = $this->limiter(enabled: true, limit: 1);
        $this->requests->pop();

        self::assertTrue($limiter->accept('form', null, null));
        self::assertFalse($limiter->accept('form', null, null));
    }

    private function fromIp(string $ip): void
    {
        $this->requests->push(Request::create('/', server: ['REMOTE_ADDR' => $ip]));
    }

    private function limiter(bool $enabled, int $limit = 2, int $minutes = 1): SubmitRateLimiter
    {
        return new SubmitRateLimiter(
            new ArrayAdapter(),
            new LockFactory(new InMemoryStore()),
            $this->requests,
            $enabled,
            $limit,
            $minutes,
        );
    }
}
