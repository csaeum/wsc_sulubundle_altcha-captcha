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

namespace WSC\SuluFormAltchaBundle\Tests\Support;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\SolveChallengeOptions;
use WSC\SuluFormAltchaBundle\Service\AltchaService;

/**
 * Spielt in den Tests die Rolle des Widgets: löst eine Challenge und baut den Payload.
 */
final class PayloadFactory
{
    public const KEY = 'test-hmac-key';

    public static function service(string $key = self::KEY, int $expires = 600): AltchaService
    {
        return new AltchaService($key, 'PBKDF2/SHA-256', 1, $expires);
    }

    /**
     * @return array{challenge: array<string, mixed>, solution: array<string, mixed>}
     */
    public static function solve(?AltchaService $service = null): array
    {
        $challenge = ($service ?? self::service())->createChallenge();

        return self::solveChallenge($challenge);
    }

    /**
     * @param array<string, mixed> $challenge
     *
     * @return array{challenge: array<string, mixed>, solution: array<string, mixed>}
     */
    public static function solveChallenge(array $challenge): array
    {
        $solution = (new Altcha())->solveChallenge(new SolveChallengeOptions(
            algorithm: new Pbkdf2(),
            challenge: Challenge::fromArray($challenge),
        ));

        if (null === $solution) {
            throw new \RuntimeException('The test challenge could not be solved.');
        }

        return ['challenge' => $challenge, 'solution' => $solution->toArray()];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function encode(array $payload): string
    {
        return base64_encode(json_encode($payload, \JSON_THROW_ON_ERROR));
    }
}
