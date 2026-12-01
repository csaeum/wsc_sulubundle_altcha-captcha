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

namespace WSC\SuluFormAltchaBundle\Tests\Functional;

use Sulu\Bundle\FormBundle\Entity\FormField;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use WSC\SuluFormAltchaBundle\Dynamic\AltchaFieldType;
use WSC\SuluFormAltchaBundle\Tests\Support\PayloadFactory;

final class FunctionalTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public static function setUpBeforeClass(): void
    {
        self::removeKernelFiles();
    }

    public static function tearDownAfterClass(): void
    {
        self::removeKernelFiles();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // FrameworkBundle registers an exception handler and does not remove it.
        restore_exception_handler();
    }

    public function testChallengeRouteIsNotCacheable(): void
    {
        $response = $this->handle(Request::create('/altcha/challenge'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertSame('no-store', $response->headers->get('Surrogate-Control'));
    }

    public function testChallengeRouteOnlyAllowsGet(): void
    {
        self::assertSame(405, $this->handle(Request::create('/altcha/challenge', 'POST'))->getStatusCode());
    }

    public function testChallengeRouteIsRateLimited(): void
    {
        // Own client address, so that the other tests do not count against this limit.
        $request = static fn (): Request => Request::create('/altcha/challenge', server: ['REMOTE_ADDR' => '192.0.2.10']);

        for ($i = 0; $i < 30; $i++) {
            self::assertSame(200, $this->handle($request())->getStatusCode());
        }

        self::assertSame(429, $this->handle($request())->getStatusCode());
    }

    public function testSubmitWithSolutionOfTheRouteIsAcceptedOnlyOnce(): void
    {
        $response = $this->handle(Request::create('/altcha/challenge'));
        $challenge = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $payload = PayloadFactory::encode(PayloadFactory::solveChallenge($challenge));

        $first = $this->form();
        $first->submit(['captcha' => $payload]);
        self::assertTrue($first->isValid(), (string) $first->getErrors(true));

        $second = $this->form();
        $second->submit(['captcha' => $payload]);
        self::assertFalse($second->isValid());
    }

    public function testSubmitWithInvalidPayloadShowsTranslatedError(): void
    {
        $form = $this->form();
        $form->submit(['captcha' => 'invalid']);

        self::assertFalse($form->isValid());
        self::assertSame(
            'The security check failed. Please solve it again.',
            $this->firstErrorMessage($form->get('captcha')),
        );
    }

    public function testThemeRendersWidgetWithoutChallengeAndWithoutSubmittedValue(): void
    {
        $form = $this->form();
        $form->submit(['captcha' => 'submitted-value']);

        $request = Request::create('/page');
        $request->setLocale('de_at');
        $requestStack = self::getContainer()->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $requestStack);
        $requestStack->push($request);

        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $html = $twig->createTemplate(
            "{% form_theme form '@WSCSuluFormAltcha/form/altcha_theme.html.twig' %}{{ form(form) }}",
        )->render(['form' => $form->createView()]);

        self::assertStringContainsString('<altcha-widget', $html);
        self::assertStringContainsString('challenge="/altcha/challenge"', $html);
        self::assertStringContainsString('name="form[captcha]"', $html);
        self::assertStringContainsString('language="de"', $html);
        self::assertStringContainsString(' auto="off"', $html);
        self::assertStringNotContainsString('configuration=', $html);
        self::assertStringContainsString('altcha-3.6.0/i18n/de.js', $html);
        self::assertStringContainsString('class="width-full"', $html);
        self::assertStringContainsString('<li', $html);
        self::assertStringNotContainsString('submitted-value', $html);
        self::assertStringNotContainsString('signature', $html);
        self::assertDoesNotMatchRegularExpression('#(src|href|challenge)="(https?:)?//#', $html);
    }

    private static function removeKernelFiles(): void
    {
        (new Filesystem())->remove(sys_get_temp_dir() . '/wsc-altcha-tests/' . getmypid());
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function firstErrorMessage(FormInterface $form): string
    {
        $errors = $form->getErrors();
        self::assertCount(1, $errors);

        foreach ($errors as $error) {
            // @phpstan-ignore method.notFound (Symfony 7.4 documents FormError|FormErrorIterator here, 8 only FormError)
            return $error->getMessage();
        }

        self::fail('The form has no error.');
    }

    private function handle(Request $request): Response
    {
        $kernel = self::$booted ? self::$kernel : self::bootKernel();
        self::assertNotNull($kernel);

        return $kernel->handle($request);
    }

    /**
     * @return FormInterface<mixed>
     */
    private function form(): FormInterface
    {
        if (!self::$booted) {
            self::bootKernel();
        }

        $factory = self::getContainer()->get('test.form_factory');
        self::assertInstanceOf(FormFactoryInterface::class, $factory);
        $builder = $factory->createBuilder(FormType::class);

        $field = new FormField();
        $field->setKey('captcha');
        (new AltchaFieldType())->build($builder, $field, 'de', ['attr' => ['width' => 'full']]);

        return $builder->getForm();
    }
}
