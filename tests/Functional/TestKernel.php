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

use Psr\Log\NullLogger;
use Sulu\Bundle\FormBundle\Dynamic\FormFieldTypeInterface;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use WSC\SuluFormAltchaBundle\WSCSuluFormAltchaBundle;

/**
 * Kleinste Anwendung mit echtem Container, Routing, Twig und Validator.
 * Sulu selbst wird nicht gestartet, nur das Theme des SuluFormBundle eingebunden.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new WSCSuluFormAltchaBundle();
    }

    // Outside of the bundle: the kernel writes files (e.g. config/reference.php) into its project directory.
    public function getProjectDir(): string
    {
        return sys_get_temp_dir() . '/wsc-altcha-tests/' . getmypid();
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/cache';
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/log';
    }

    private function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $container->loadFromExtension('framework', [
            'test' => true,
            'secret' => 'test',
            'http_method_override' => false,
            'form' => ['enabled' => true],
            'csrf_protection' => false,
            'validation' => ['enabled' => true],
            'translator' => true,
            'lock' => 'in-memory',
            // An array cache would be emptied between requests and hide the rate limit.
            'cache' => ['app' => 'cache.adapter.filesystem'],
        ]);

        // Keeps the debug log of the test application out of the PHPUnit output.
        $container->register('logger', NullLogger::class);

        $container->setAlias('test.form_factory', 'form.factory')->setPublic(true);

        $suluViews = \dirname((string) (new \ReflectionClass(FormFieldTypeInterface::class))->getFileName(), 2)
            . '/Resources/views';

        $container->loadFromExtension('twig', [
            'strict_variables' => true,
            'paths' => [$suluViews => 'SuluForm'],
        ]);

        $container->loadFromExtension('wsc_sulu_form_altcha', [
            'hmac_key' => 'test-hmac-key',
            'cost' => 1,
        ]);
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@WSCSuluFormAltchaBundle/config/routes.php');
    }
}
