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

namespace Ecommit\CrudBundle\DependencyInjection;

use Ecommit\CrudBundle\Form\Filter\FilterInterface;
use Ecommit\CrudBundle\Form\Searcher\SearcherInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

/**
 * @internal
 */
final class EcommitCrudExtension extends Extension implements PrependExtensionInterface
{
    /**
     * Loads a specific configuration.
     *
     * @param array<mixed>     $configs   An array of configuration values
     * @param ContainerBuilder $container A ContainerBuilder instance
     *
     * @throws \InvalidArgumentException When provided tag is not defined in this extension
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        /** @var array{theme: string, icon_theme: string, twig_functions_configuration: array<string, array<string, mixed>>} $configs */
        $configs = $this->processConfiguration($configuration, $configs);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__.'/../../config'));
        $loader->load('crud.php');
        $loader->load('filters.php');

        $container->setParameter('ecommit_crud.theme', $configs['theme']);
        $container->setParameter('ecommit_crud.icon_theme', $configs['icon_theme']);
        $container->setParameter('ecommit_crud.twig_functions_configuration', $configs['twig_functions_configuration']);

        $container->registerForAutoconfiguration(FilterInterface::class)->addTag('ecommit_crud.filter');

        // Searchers are stored in the session: they are data objects, not services
        $container->registerForAutoconfiguration(SearcherInterface::class)->addTag('container.excluded', [
            'source' => 'because searchers are stored in the session and must not be services (to use a service in a searcher, pass it in the search form options)',
        ]);
    }

    public function prepend(ContainerBuilder $container): void
    {
        // Form theme of EntityAjaxType: added before the form themes of the application, which can therefore override it
        // (the last form theme has priority)
        if ($container->hasExtension('twig')) {
            $container->prependExtensionConfig('twig', [
                'form_themes' => ['@EcommitCrud/Form/entity_ajax.html.twig'],
            ]);
        }

        // AssetMapper: the JavaScript files are available with the same paths as in the npm package
        // (e.g. "@e-commit/crud-bundle/js/crud.js")
        // Class name as a string: symfony/asset-mapper is an optional dependency
        if (interface_exists('Symfony\Component\AssetMapper\AssetMapperInterface')) {
            $container->prependExtensionConfig('framework', [
                'asset_mapper' => [
                    'paths' => [
                        \dirname(__DIR__, 2).'/assets/js' => '@e-commit/crud-bundle/js',
                    ],
                ],
            ]);
        }
    }
}
