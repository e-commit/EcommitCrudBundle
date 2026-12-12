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

namespace Ecommit\CrudBundle\Tests\DependencyInjection;

use Ecommit\CrudBundle\DependencyInjection\EcommitCrudExtension;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Filter\MyFilter;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\UserSearcher;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\TwigBundle\DependencyInjection\Configuration as TwigConfiguration;
use Symfony\Bundle\TwigBundle\DependencyInjection\TwigExtension;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Compiler\ResolveInstanceofConditionalsPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class EcommitCrudExtensionTest extends KernelTestCase
{
    protected function setUp(): void
    {
        static::bootKernel();
    }

    public function testAutoconfigureTag(): void
    {
        $crudFilters = self::getContainer()->get('ecommit_crud.filters');

        $this->assertTrue($crudFilters->has(MyFilter::class));
    }

    public function testSearcherIsExcludedFromContainer(): void
    {
        $container = new ContainerBuilder();
        $extension = new EcommitCrudExtension();
        $extension->load([[
            'theme' => '@EcommitCrud/Theme/base.html.twig',
            'icon_theme' => '@EcommitCrud/IconTheme/base.html.twig',
        ]], $container);
        $container->register(UserSearcher::class, UserSearcher::class)->setAutoconfigured(true);
        (new ResolveInstanceofConditionalsPass())->process($container);

        $this->assertTrue($container->getDefinition(UserSearcher::class)->hasTag('container.excluded'));
    }

    public function testFormThemeCanBeOverriddenByTheApplication(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new TwigExtension());
        $container->loadFromExtension('twig', ['form_themes' => ['app_form_theme.html.twig']]);
        (new EcommitCrudExtension())->prepend($container);

        $twigConfig = (new Processor())->processConfiguration(new TwigConfiguration(), $container->getExtensionConfig('twig'));

        // The last form theme has priority: the form theme of the application can override the form theme of the bundle
        $this->assertSame(['form_div_layout.html.twig', '@EcommitCrud/Form/entity_ajax.html.twig', 'app_form_theme.html.twig'], $twigConfig['form_themes']);
    }

    public function testTwigFunctionsConfiguration(): void
    {
        $twigFunctionsConfiguration = [
            'crud_td' => ['td_attr' => ['class' => 'my-class']],
            'crud_th' => ['label' => 'my-label'],
            'paginator_links' => ['page_parameter' => 'p'],
        ];
        $container = $this->loadTwigFunctionsConfiguration($twigFunctionsConfiguration);

        $this->assertSame($twigFunctionsConfiguration, $container->getParameter('ecommit_crud.twig_functions_configuration'));
    }

    public function testUnknownFunctionInTwigFunctionsConfiguration(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Unknown Twig function(s) "crud_tdd".');

        $this->loadTwigFunctionsConfiguration(['crud_tdd' => []]);
    }

    #[DataProvider('getTestTdEscapeIsForbiddenInTwigFunctionsConfigurationProvider')]
    public function testTdEscapeIsForbiddenInTwigFunctionsConfiguration(string $functionName, ?bool $escape): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The "escape" option of "crud_td" cannot be defined globally');

        $this->loadTwigFunctionsConfiguration([$functionName => ['escape' => $escape]]);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestTdEscapeIsForbiddenInTwigFunctionsConfigurationProvider(): array
    {
        return [
            ['crud_td', false],
            ['crud_td', true],
            ['crud_td', null],
            ['crud-td', false], // Key normalized by Symfony
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $twigFunctionsConfiguration
     */
    private function loadTwigFunctionsConfiguration(array $twigFunctionsConfiguration): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new EcommitCrudExtension())->load([[
            'theme' => '@EcommitCrud/Theme/base.html.twig',
            'icon_theme' => '@EcommitCrud/IconTheme/base.html.twig',
            'twig_functions_configuration' => $twigFunctionsConfiguration,
        ]], $container);

        return $container;
    }
}
