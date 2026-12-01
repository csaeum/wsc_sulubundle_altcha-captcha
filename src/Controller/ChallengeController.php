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

namespace WSC\SuluFormAltchaBundle\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use WSC\SuluFormAltchaBundle\Service\AltchaService;

/**
 * Öffentlicher Endpunkt, von dem das Widget per XHR eine neue Challenge holt.
 */
final class ChallengeController
{
    private const NO_CACHE_HEADERS = [
        'Cache-Control' => 'no-store, private',
        'Surrogate-Control' => 'no-store',
    ];

    public function __construct(
        private readonly AltchaService $altchaService,
        private readonly RateLimiterFactoryInterface $rateLimiter,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $limit = $this->rateLimiter->create($request->getClientIp() ?? 'unknown')->consume();

        if (!$limit->isAccepted()) {
            $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());

            return new JsonResponse(
                ['error' => 'too_many_requests'],
                Response::HTTP_TOO_MANY_REQUESTS,
                self::NO_CACHE_HEADERS + ['Retry-After' => (string) $retryAfter],
            );
        }

        return new JsonResponse($this->altchaService->createChallenge(), Response::HTTP_OK, self::NO_CACHE_HEADERS);
    }
}
