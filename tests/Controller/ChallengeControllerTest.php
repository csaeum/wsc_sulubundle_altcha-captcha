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

namespace WSC\SuluFormAltchaBundle\Tests\Controller;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use WSC\SuluFormAltchaBundle\Controller\ChallengeController;
use WSC\SuluFormAltchaBundle\Tests\Support\PayloadFactory;

final class ChallengeControllerTest extends TestCase
{
    public function testReturnsFreshSignedChallengeThatMustNotBeCached(): void
    {
        $controller = $this->controller(limit: 5);

        $first = $controller(Request::create('/altcha/challenge'));
        $second = $controller(Request::create('/altcha/challenge'));

        self::assertSame(200, $first->getStatusCode());
        self::assertTrue($first->headers->hasCacheControlDirective('no-store'));
        self::assertTrue($first->headers->hasCacheControlDirective('private'));
        self::assertSame('no-store', $first->headers->get('Surrogate-Control'));

        $data = json_decode((string) $first->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertNotEmpty($data['signature']);
        self::assertGreaterThan(time(), $data['parameters']['expiresAt']);
        self::assertNotSame($first->getContent(), $second->getContent());
    }

    public function testRejectsTooManyRequestsPerClient(): void
    {
        $controller = $this->controller(limit: 1);
        $client = Request::create('/altcha/challenge', server: ['REMOTE_ADDR' => '192.0.2.1']);
        $otherClient = Request::create('/altcha/challenge', server: ['REMOTE_ADDR' => '192.0.2.2']);

        self::assertSame(200, $controller($client)->getStatusCode());

        $rejected = $controller($client);
        self::assertSame(429, $rejected->getStatusCode());
        self::assertTrue($rejected->headers->hasCacheControlDirective('no-store'));
        self::assertGreaterThanOrEqual(1, (int) $rejected->headers->get('Retry-After'));

        self::assertSame(200, $controller($otherClient)->getStatusCode());
    }

    private function controller(int $limit): ChallengeController
    {
        return new ChallengeController(
            PayloadFactory::service(),
            new RateLimiterFactory(
                ['id' => 'test', 'policy' => 'fixed_window', 'limit' => $limit, 'interval' => '1 minute'],
                new InMemoryStorage(),
            ),
        );
    }
}
