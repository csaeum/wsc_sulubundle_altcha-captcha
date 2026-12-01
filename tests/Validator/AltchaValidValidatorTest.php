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
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\ConstraintValidatorFactoryInterface;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;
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

    private function validator(CacheItemPoolInterface $cache): ValidatorInterface
    {
        $altchaValidator = new AltchaValidValidator(PayloadFactory::service(), $cache, $this->lockFactory);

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
