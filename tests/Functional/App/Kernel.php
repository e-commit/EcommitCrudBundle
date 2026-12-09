<?php

declare(strict_types=1);

/*
 * This file is part of the EcommitCrudBundle package.
 *
 * (c) E-commit <contact@e-commit.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Ecommit\CrudBundle\Tests\Functional\App;

use Composer\InstalledVersions;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\Bundle\FixturesBundle\DoctrineFixturesBundle;
use Doctrine\ORM\Configuration as OrmConfiguration;
use Ecommit\CrudBundle\EcommitCrudBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Reprise\RepriseBundle;
use Symfony\WebpackEncoreBundle\WebpackEncoreBundle;

class Kernel extends BaseKernel implements CompilerPassInterface
{
    use MicroKernelTrait;

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $loader->load($this->getProjectDir().'/config/framework.yaml');
        $loader->load($this->getProjectDir().'/config/doctrine.yaml');
        $loader->load($this->getProjectDir().'/config/security.yaml');
        $frontend = $this->getFrontend();
        $loader->load($this->getProjectDir().'/config/'.$frontend.'.yaml');
        $container->loadFromExtension('twig', [
            'globals' => [
                'frontend' => $frontend,
            ],
        ]);
        $loader->load($this->getProjectDir().'/config/ecommit_crud.yaml');
        $loader->load($this->getProjectDir().'/config/services.yaml');

        // @legacy DoctrineBundle < 3.1 (option deprecated since 3.1, as native lazy objects are always enabled)
        // @legacy ORM < 3.4 (native lazy objects not supported, and option unknown to the lowest DoctrineBundle versions)
        if (\PHP_VERSION_ID >= 80400
            && version_compare((string) InstalledVersions::getVersion('doctrine/doctrine-bundle'), '3.1', '<')
            && method_exists(OrmConfiguration::class, 'enableNativeLazyObjects') // @phpstan-ignore function.alreadyNarrowedType (Always true with ORM >= 3.4)
        ) {
            $container->loadFromExtension('doctrine', [
                'orm' => [
                    'enable_native_lazy_objects' => true,
                ],
            ]);
        }
    }

    public function process(ContainerBuilder $container): void
    {
        // Bug with tests and symfony/stopwatch
        $container->removeDefinition('debug.event_dispatcher');
        $container->removeDefinition('debug.controller_resolver');
        $container->removeDefinition('debug.argument_resolver');

        // @legacy Doctrine ORM < 3.8
        if (method_exists(OrmConfiguration::class, 'setUseSchemaEditorApi')) { // @phpstan-ignore function.alreadyNarrowedType (Always true with ORM >= 3.8)
            $container->getDefinition('doctrine.orm.default_configuration')->addMethodCall('setUseSchemaEditorApi', [true]);
        }
    }

    /**
     * @return iterable<Bundle>
     */
    public function registerBundles(): iterable
    {
        $bundles = [
            new TwigBundle(),
            new DoctrineBundle(),
            new DoctrineFixturesBundle(),
            new FrameworkBundle(),
            new SecurityBundle(),
            new EcommitCrudBundle(),
        ];
        // See getFrontend()
        if (class_exists(WebpackEncoreBundle::class)) {
            $bundles[] = new WebpackEncoreBundle();
        }
        if (class_exists(RepriseBundle::class)) {
            $bundles[] = new RepriseBundle();
        }

        return $bundles; // @phpstan-ignore return.type (WebpackEncoreBundle and RepriseBundle are unknown when they are not installed)
    }

    /**
     * Frontend tool: Webpack Encore or Symfony Reprise if installed, AssetMapper otherwise (see the CI).
     *
     * @return 'webpack_encore'|'reprise'|'asset_mapper'
     */
    private function getFrontend(): string
    {
        return match (true) {
            class_exists(WebpackEncoreBundle::class) => 'webpack_encore',
            class_exists(RepriseBundle::class) => 'reprise',
            default => 'asset_mapper',
        };
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import($this->getProjectDir().'/config/routes.yaml');
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }
}
