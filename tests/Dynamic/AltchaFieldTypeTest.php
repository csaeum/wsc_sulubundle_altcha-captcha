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

namespace WSC\SuluFormAltchaBundle\Tests\Dynamic;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\FormBundle\Entity\FormField;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\ConstraintValidatorFactoryInterface;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Validation;
use WSC\SuluFormAltchaBundle\Dynamic\AltchaFieldType;
use WSC\SuluFormAltchaBundle\Form\Type\AltchaType;
use WSC\SuluFormAltchaBundle\Service\SubmitRateLimiter;
use WSC\SuluFormAltchaBundle\Tests\Support\PayloadFactory;
use WSC\SuluFormAltchaBundle\Validator\AltchaValid;
use WSC\SuluFormAltchaBundle\Validator\AltchaValidValidator;

final class AltchaFieldTypeTest extends TestCase
{
    public function testConfigurationPointsToExistingAdminXml(): void
    {
        $configuration = (new AltchaFieldType())->getConfiguration();

        self::assertSame('wsc_altcha.type', $configuration->getTitle());
        self::assertSame('special', $configuration->getGroup());
        self::assertFileExists($configuration->getXmlPath());

        $document = new \DOMDocument();
        self::assertTrue($document->load($configuration->getXmlPath()));
    }

    public function testBuildsUnmappedCaptchaField(): void
    {
        // SuluFormBundle adds NotBlank for required fields; it must not cause a second error.
        $field = $this->buildForm(['constraints' => [new NotBlank()], 'required' => false])->get('captcha');

        self::assertInstanceOf(AltchaType::class, $field->getConfig()->getType()->getInnerType());
        self::assertFalse($field->getConfig()->getMapped());

        $constraints = $field->getConfig()->getOption('constraints');
        self::assertCount(1, $constraints);
        self::assertInstanceOf(AltchaValid::class, $constraints[0]);
    }

    public function testPassesFormSettingsToTheConstraint(): void
    {
        $constraint = $this->constraintFor(['rate_limit_attempts' => '3', 'rate_limit_minutes' => 5]);

        self::assertSame(3, $constraint->attempts);
        self::assertSame(5, $constraint->minutes);
        self::assertSame('captcha', $constraint->scope);
    }

    public function testEmptyFormSettingsMeanTheDefault(): void
    {
        foreach ([[], ['rate_limit_attempts' => '', 'rate_limit_minutes' => null], ['rate_limit_attempts' => 'abc']] as $options) {
            $constraint = $this->constraintFor($options);

            self::assertNull($constraint->attempts);
            self::assertNull($constraint->minutes);
        }
    }

    public function testZeroAttemptsAreKeptToDisableTheLimit(): void
    {
        self::assertSame(0, $this->constraintFor(['rate_limit_attempts' => 0])->attempts);
    }

    public function testScopeUsesTheFieldIdWhenAvailable(): void
    {
        $field = new FormField();
        $field->setKey('captcha');
        (new \ReflectionProperty(FormField::class, 'id'))->setValue($field, 42);

        self::assertSame('42', $this->constraintFor([], $field)->scope);
    }

    public function testSubmitWithValidSolutionIsValid(): void
    {
        $form = $this->buildForm();
        $form->submit(['captcha' => PayloadFactory::encode(PayloadFactory::solve())]);

        self::assertTrue($form->isValid());
    }

    public function testSubmitWithoutTheFieldIsInvalid(): void
    {
        $form = $this->buildForm();
        $form->submit([]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('captcha')->getErrors());
    }

    public function testSubmitWithInvalidSolutionShowsErrorAtTheField(): void
    {
        $form = $this->buildForm();
        $form->submit(['captcha' => 'invalid']);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('captcha')->getErrors());
        self::assertCount(0, $form->getErrors());
    }

    public function testSubmitWithAnArrayIsInvalid(): void
    {
        $form = $this->buildForm();
        $form->submit(['captcha' => ['unexpected']]);

        self::assertFalse($form->isValid());
    }

    /**
     * @param array<string, mixed> $translationOptions
     */
    private function constraintFor(array $translationOptions, ?FormField $field = null): AltchaValid
    {
        $field ??= new FormField();
        $field->setKey('captcha');

        $translation = $field->getTranslation('de', true);
        $translation->setOptions($translationOptions);

        $builder = Forms::createFormFactoryBuilder()->getFormFactory()->createBuilder(FormType::class);
        (new AltchaFieldType())->build($builder, $field, 'de', []);

        $constraints = $builder->get('captcha')->getOption('constraints');
        self::assertIsArray($constraints);
        self::assertInstanceOf(AltchaValid::class, $constraints[0]);

        return $constraints[0];
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return FormInterface<mixed>
     */
    private function buildForm(array $options = []): FormInterface
    {
        $altchaValidator = new AltchaValidValidator(
            PayloadFactory::service(),
            new ArrayAdapter(),
            new LockFactory(new InMemoryStore()),
            new SubmitRateLimiter(new ArrayAdapter(), new LockFactory(new InMemoryStore()), new RequestStack(), false, 2, 1),
        );

        $factory = new class ($altchaValidator) implements ConstraintValidatorFactoryInterface {
            private readonly ConstraintValidatorFactory $fallback;

            public function __construct(private readonly ConstraintValidator $validator)
            {
                $this->fallback = new ConstraintValidatorFactory();
            }

            public function getInstance(Constraint $constraint): ConstraintValidatorInterface
            {
                return $constraint instanceof AltchaValid ? $this->validator : $this->fallback->getInstance($constraint);
            }
        };

        $validator = Validation::createValidatorBuilder()
            ->setConstraintValidatorFactory($factory)
            ->getValidator();

        $builder = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension($validator))
            ->getFormFactory()
            ->createBuilder(FormType::class);

        $field = new FormField();
        $field->setKey('captcha');

        (new AltchaFieldType())->build($builder, $field, 'de', $options);

        return $builder->getForm();
    }
}
