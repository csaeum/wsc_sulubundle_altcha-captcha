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

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\HmacAlgorithm;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;

/**
 * Einzige Klasse, die mit der Bibliothek altcha-org/altcha spricht.
 * Erzeugt signierte Challenges und prüft Lösungen (ohne Replay-Schutz).
 */
final class AltchaService
{
    private const COUNTER_MIN = 500;
    private const COUNTER_MAX = 1500;

    // A genuine payload is well below 1 KiB.
    private const MAX_PAYLOAD_LENGTH = 4096;

    public function __construct(
        #[\SensitiveParameter]
        private readonly string $hmacKey,
        private readonly string $algorithm,
        private readonly int $cost,
        private readonly int $expires,
    ) {
    }

    /**
     * @return array<string, mixed> Challenge im Antwortformat für das Altcha-Widget
     */
    public function createChallenge(): array
    {
        return $this->altcha()->createChallenge(new CreateChallengeOptions(
            algorithm: $this->keyDerivation(),
            cost: $this->cost,
            counter: random_int(self::COUNTER_MIN, self::COUNTER_MAX),
            expiresAt: time() + $this->expires,
        ))->toArray();
    }

    /**
     * Prüft den vom Widget gesendeten Base64-Payload.
     *
     * @return VerifiedSolution|null null, wenn der Payload fehlerhaft, unsigniert,
     *                               manipuliert, falsch gelöst oder abgelaufen ist
     */
    public function verify(string $payload): ?VerifiedSolution
    {
        // Resolved outside the try block: a missing key must not look like a wrong solution.
        $altcha = $this->altcha();
        $keyDerivation = $this->keyDerivation();

        if ('' === $payload || \strlen($payload) > self::MAX_PAYLOAD_LENGTH) {
            return null;
        }

        try {
            $decoded = Payload::fromBase64($payload);
            $signature = $decoded->challenge->signature;
            $expiresAt = $decoded->challenge->parameters->expiresAt;

            // The library treats a challenge without expiry as valid forever.
            if (null === $signature || '' === $signature || null === $expiresAt || $expiresAt <= 0) {
                return null;
            }

            $result = $altcha->verifySolution(new VerifySolutionOptions($decoded, $keyDerivation));
        } catch (\Throwable) {
            // Client input: anything the library cannot process is simply invalid.
            return null;
        }

        return $result->verified ? new VerifiedSolution($signature, (int) ceil($expiresAt)) : null;
    }

    private function altcha(): Altcha
    {
        if ('' === trim($this->hmacKey)) {
            throw new \LogicException('The option "wsc_sulu_form_altcha.hmac_key" must not be empty.');
        }

        return new Altcha($this->hmacKey);
    }

    private function keyDerivation(): Pbkdf2
    {
        return new Pbkdf2(match ($this->algorithm) {
            'PBKDF2/SHA-256' => HmacAlgorithm::SHA256,
            'PBKDF2/SHA-384' => HmacAlgorithm::SHA384,
            'PBKDF2/SHA-512' => HmacAlgorithm::SHA512,
            default => throw new \LogicException(\sprintf('Unsupported algorithm "%s".', $this->algorithm)),
        });
    }
}
