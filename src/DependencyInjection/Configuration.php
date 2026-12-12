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

use Ecommit\CrudBundle\Twig\CrudExtension;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your config files.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 *
 * @internal
 */
final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('ecommit_crud');
        /** @var ArrayNodeDefinition $rootNode */
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->stringNode('theme')->isRequired()
                ->end()
                ->stringNode('icon_theme')->isRequired()
                ->end()
                ->arrayNode('twig_functions_configuration')
                    ->treatNullLike([])
                    ->prototype('variable')->end()
                    ->validate()
                        // A misspelled function would be ignored without error
                        ->ifTrue(static fn (array $value): bool => [] !== array_diff(array_keys($value), CrudExtension::CONFIGURABLE_FUNCTIONS))
                        ->then(static function (array $value): never {
                            throw new \InvalidArgumentException(\sprintf('Unknown Twig function(s) "%s". Available functions: "%s".', implode('", "', array_diff(array_keys($value), CrudExtension::CONFIGURABLE_FUNCTIONS)), implode('", "', CrudExtension::CONFIGURABLE_FUNCTIONS)));
                        })
                    ->end()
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
