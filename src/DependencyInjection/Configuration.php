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

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your config files.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
final class Configuration implements ConfigurationInterface
{
    /**
     * @psalm-suppress PossiblyUndefinedMethod
     * @psalm-suppress PossiblyNullReference
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('ecommit_crud');
        /** @var ArrayNodeDefinition $rootNode */
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->scalarNode('theme')->isRequired() // @legacy SF < 7.2 (string node introduced in Symfony 7.2)
                    ->validate()
                        ->ifTrue(static fn (mixed $value): bool => !\is_string($value))
                        ->thenInvalid('Invalid theme')
                    ->end()
                ->end()
                ->scalarNode('icon_theme')->isRequired() // @legacy SF < 7.2 (string node introduced in Symfony 7.2)
                    ->validate()
                        ->ifTrue(static fn (mixed $value): bool => !\is_string($value))
                        ->thenInvalid('icon_theme')
                    ->end()
                ->end()
                ->arrayNode('twig_functions_configuration')
                    ->treatNullLike([])
                    ->prototype('variable')->end()
                    ->validate()
                        // Security: this would disable the escaping of all cells of all CRUDs (XSS)
                        ->ifTrue(static fn (array $value): bool => \is_array($value['crud_td'] ?? null) && \array_key_exists('escape', $value['crud_td']))
                        ->thenInvalid('The "escape" option of "crud_td" cannot be defined globally. Define it when calling the "crud_td" Twig function.')
                    ->end()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
