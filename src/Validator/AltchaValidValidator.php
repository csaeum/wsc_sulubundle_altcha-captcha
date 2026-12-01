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

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use WSC\SuluFormAltchaBundle\Service\AltchaService;
use WSC\SuluFormAltchaBundle\Service\SubmitRateLimiter;
use WSC\SuluFormAltchaBundle\Service\VerifiedSolution;

/**
 * Prüft die Lösung und stellt sicher, dass jede Lösung nur einmal verwendet wird.
 */
final class AltchaValidValidator extends ConstraintValidator
{
    private const KEY_PREFIX = 'wsc_altcha_used_';

    public function __construct(
        private readonly AltchaService $altchaService,
        private readonly CacheItemPoolInterface $replayCache,
        private readonly LockFactory $lockFactory,
        private readonly SubmitRateLimiter $submitRateLimiter,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof AltchaValid) {
            throw new UnexpectedTypeException($constraint, AltchaValid::class);
        }

        // Every attempt counts, successful or not. A rejected attempt does not touch the solution.
        if (!$this->submitRateLimiter->accept($constraint->scope, $constraint->attempts, $constraint->minutes)) {
            $this->context->buildViolation($constraint->rateLimitMessage)->addViolation();

            return;
        }

        // Unlike most constraints, empty values are violations: a captcha is never optional.
        $solution = \is_string($value) ? $this->altchaService->verify($value) : null;

        if (null === $solution || !$this->consume($solution)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }

    /**
     * Merkt sich die Lösung bis zu ihrem Ablauf.
     *
     * @return bool false, wenn die Lösung schon verwendet wurde, gerade verarbeitet
     *              wird oder nicht gespeichert werden konnte
     */
    private function consume(VerifiedSolution $solution): bool
    {
        // The signature identifies the challenge, however the payload is encoded.
        $key = self::KEY_PREFIX . hash('sha256', $solution->signature);

        // PSR-6 has no atomic "add": without the lock, parallel requests could all pass isHit().
        $lock = $this->lockFactory->createLock($key);

        if (!$lock->acquire()) {
            return false;
        }

        try {
            $item = $this->replayCache->getItem($key);

            if ($item->isHit()) {
                return false;
            }

            $item->set(true);
            // One extra second covers the rounding of the expiry timestamp.
            $item->expiresAt(new \DateTimeImmutable('@' . ($solution->expiresAt + 1)));

            return $this->replayCache->save($item);
        } finally {
            $lock->release();
        }
    }
}
