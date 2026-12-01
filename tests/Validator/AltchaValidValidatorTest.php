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

namespace WSC\SuluFormAltchaBundle\Tests\Validator;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\ConstraintValidatorFactoryInterface;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use WSC\SuluFormAltchaBundle\Service\SubmitRateLimiter;
use WSC\SuluFormAltchaBundle\Tests\Support\PayloadFactory;
use WSC\SuluFormAltchaBundle\Validator\AltchaValid;
use WSC\SuluFormAltchaBundle\Validator\AltchaValidValidator;

final class AltchaValidValidatorTest extends TestCase
{
    private ArrayAdapter $cache;
    private LockFactory $lockFactory;

    protected function setUp(): void
    {
        $this->cache = new ArrayAdapter();
        $this->lockFactory = new LockFactory(new InMemoryStore());
    }

    public function testValidSolutionIsAccepted(): void
    {
        self::assertTrue($this->isValid(PayloadFactory::encode(PayloadFactory::solve())));
    }

    #[DataProvider('malformedValues')]
    public function testMalformedValueIsRejected(mixed $value): void
    {
        self::assertFalse($this->isValid($value));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function malformedValues(): iterable
    {
        yield 'null' => [null];
        yield 'empty string' => [''];
        yield 'array' => [['challenge' => []]];
        yield 'integer' => [1];
        yield 'not base64' => ['%%%'];
        yield 'not JSON' => [base64_encode('nope')];
        yield 'empty object' => [base64_encode('{}')];
        yield 'oversized' => [str_repeat('A', 5000)];
    }

    public function testWrongSolutionIsRejected(): void
    {
        $payload = PayloadFactory::solve();
        $payload['solution']['derivedKey'] = str_repeat('0', 64);

        self::assertFalse($this->isValid(PayloadFactory::encode($payload)));
    }

    public function testTamperedChallengeIsRejected(): void
    {
        $payload = PayloadFactory::solve();
        $payload['challenge']['parameters']['expiresAt'] += 3600;

        self::assertFalse($this->isValid(PayloadFactory::encode($payload)));
    }

    public function testChallengeSignedWithAnotherKeyIsRejected(): void
    {
        $payload = PayloadFactory::solve(PayloadFactory::service('another-key'));

        self::assertFalse($this->isValid(PayloadFactory::encode($payload)));
    }

    public function testExpiredSolutionIsRejected(): void
    {
        $payload = PayloadFactory::solve(PayloadFactory::service(expires: -10));

        self::assertFalse($this->isValid(PayloadFactory::encode($payload)));
    }

    /**
     * Regression test for CVE-2026-71481: the signature check must never be skipped.
     */
    public function testMissingSignatureIsRejected(): void
    {
        $payload = PayloadFactory::solve();
        unset($payload['challenge']['signature']);

        self::assertFalse($this->isValid(PayloadFactory::encode($payload)));
    }

    public function testEmptySignatureIsRejected(): void
    {
        $payload = PayloadFactory::solve();
        $payload['challenge']['signature'] = '';

        self::assertFalse($this->isValid(PayloadFactory::encode($payload)));
    }

    public function testCorrectlySignedChallengeWithoutExpiryIsRejected(): void
    {
        $challenge = (new Altcha(PayloadFactory::KEY))->createChallenge(
            new CreateChallengeOptions(algorithm: new Pbkdf2(), cost: 1, counter: 5),
        )->toArray();

        self::assertFalse($this->isValid(PayloadFactory::encode(PayloadFactory::solveChallenge($challenge))));
    }

    public function testReplayedSolutionIsRejected(): void
    {
        $value = PayloadFactory::encode(PayloadFactory::solve());

        self::assertTrue($this->isValid($value));
        self::assertFalse($this->isValid($value));
    }

    public function testReplayWithDifferentEncodingIsRejected(): void
    {
        $payload = PayloadFactory::solve();

        self::assertTrue($this->isValid(PayloadFactory::encode($payload)));

        $payload['solution']['time'] = 123.4;
        $payload['unknown'] = 'changes the encoded string only';

        self::assertFalse($this->isValid(PayloadFactory::encode($payload)));
    }

    public function testFailedAttemptDoesNotConsumeTheChallenge(): void
    {
        $payload = PayloadFactory::solve();
        $wrong = $payload;
        $wrong['solution']['derivedKey'] = str_repeat('0', 64);

        self::assertFalse($this->isValid(PayloadFactory::encode($wrong)));
        self::assertTrue($this->isValid(PayloadFactory::encode($payload)));
    }

    public function testUsedSolutionIsRememberedUntilItExpires(): void
    {
        $payload = PayloadFactory::solve();
        $this->isValid(PayloadFactory::encode($payload));

        $key = 'wsc_altcha_used_' . hash('sha256', $payload['challenge']['signature']);
        self::assertTrue($this->cache->hasItem($key));
    }

    public function testSolutionCurrentlyBeingProcessedIsRejected(): void
    {
        $payload = PayloadFactory::solve();
        $lock = $this->lockFactory->createLock(
            'wsc_altcha_used_' . hash('sha256', $payload['challenge']['signature']),
        );
        self::assertTrue($lock->acquire());

        self::assertFalse($this->isValid(PayloadFactory::encode($payload)));
    }

    public function testSolutionIsRejectedIfItCannotBeRemembered(): void
    {
        $item = $this->createStub(CacheItemInterface::class);
        $item->method('isHit')->willReturn(false);
        $item->method('set')->willReturnSelf();
        $item->method('expiresAt')->willReturnSelf();

        $cache = $this->createStub(CacheItemPoolInterface::class);
        $cache->method('getItem')->willReturn($item);
        $cache->method('save')->willReturn(false);

        $validator = $this->validator($cache);

        self::assertCount(1, $validator->validate(PayloadFactory::encode(PayloadFactory::solve()), new AltchaValid()));
    }

    public function testAttemptOverTheSubmitLimitIsRejectedWithItsOwnMessage(): void
    {
        $limiter = $this->submitLimiter(enabled: true, limit: 1);
        $validator = $this->validator($this->cache, $limiter);

        self::assertCount(0, $validator->validate(PayloadFactory::encode(PayloadFactory::solve()), new AltchaValid()));

        $violations = $validator->validate(PayloadFactory::encode(PayloadFactory::solve()), new AltchaValid());

        self::assertCount(1, $violations);
        self::assertSame('wsc_altcha.rate_limited', $violations[0]?->getMessageTemplate());
    }

    public function testRejectedAttemptDoesNotConsumeTheSolution(): void
    {
        $payload = PayloadFactory::solve();
        $value = PayloadFactory::encode($payload);
        $key = 'wsc_altcha_used_' . hash('sha256', $payload['challenge']['signature']);

        $validator = $this->validator($this->cache, $this->submitLimiter(enabled: true, limit: 1));
        $validator->validate('', new AltchaValid());
        self::assertCount(1, $validator->validate($value, new AltchaValid()));

        self::assertFalse($this->cache->hasItem($key));
    }

    public function testFailedAttemptsCountTowardsTheSubmitLimit(): void
    {
        $validator = $this->validator($this->cache, $this->submitLimiter(enabled: true, limit: 2));

        self::assertSame('wsc_altcha.invalid', $this->firstMessage($validator->validate('x', new AltchaValid())));
        self::assertSame('wsc_altcha.invalid', $this->firstMessage($validator->validate('x', new AltchaValid())));
        self::assertSame('wsc_altcha.rate_limited', $this->firstMessage($validator->validate('x', new AltchaValid())));
    }

    public function testConstraintSettingsOverrideTheDefaultLimit(): void
    {
        $validator = $this->validator($this->cache, $this->submitLimiter(enabled: false));
        $constraint = new AltchaValid(attempts: 1, minutes: 5, scope: 'contact');

        $validator->validate('x', $constraint);

        self::assertSame('wsc_altcha.rate_limited', $this->firstMessage($validator->validate('x', $constraint)));
    }

    public function testViolationUsesTranslationKey(): void
    {
        $violations = $this->validator($this->cache)->validate('', new AltchaValid());

        self::assertCount(1, $violations);
        self::assertSame('wsc_altcha.invalid', $violations[0]?->getMessageTemplate());
    }

    private function isValid(mixed $value): bool
    {
        return 0 === \count($this->validator($this->cache)->validate($value, new AltchaValid()));
    }

    private function firstMessage(ConstraintViolationListInterface $violations): ?string
    {
        foreach ($violations as $violation) {
            return (string) $violation->getMessageTemplate();
        }

        return null;
    }

    private function submitLimiter(bool $enabled, int $limit = 2): SubmitRateLimiter
    {
        return new SubmitRateLimiter(new ArrayAdapter(), $this->lockFactory, new RequestStack(), $enabled, $limit, 1);
    }

    private function validator(CacheItemPoolInterface $cache, ?SubmitRateLimiter $limiter = null): ValidatorInterface
    {
        $altchaValidator = new AltchaValidValidator(
            PayloadFactory::service(),
            $cache,
            $this->lockFactory,
            $limiter ?? $this->submitLimiter(enabled: false),
        );

        $factory = new class ($altchaValidator) implements ConstraintValidatorFactoryInterface {
            public function __construct(private readonly ConstraintValidator $validator)
            {
            }

            public function getInstance(Constraint $constraint): ConstraintValidatorInterface
            {
                return $this->validator;
            }
        };

        return Validation::createValidatorBuilder()
            ->setConstraintValidatorFactory($factory)
            ->getValidator();
    }
}
