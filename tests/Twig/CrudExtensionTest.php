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

namespace Ecommit\CrudBundle\Tests\Twig;

use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\CrudBundle\Crud\CrudColumn;
use Ecommit\CrudBundle\Crud\CrudSession;
use Ecommit\CrudBundle\Twig\CrudExtension;
use Ecommit\Paginator\ArrayPaginator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\Markup;
use Twig\Node\Expression\ArrayExpression;

/**
 * @phpstan-import-type AjaxOptions from CrudExtension
 */
class CrudExtensionTest extends KernelTestCase
{
    protected CrudExtension $crudExtension;

    protected FormFactoryInterface $formFactory;

    protected Environment $environment;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->crudExtension = self::getContainer()->get('ecommit_crud.twig.crud_extension');
        $this->formFactory = self::getContainer()->get(FormFactoryInterface::class);
        $this->environment = self::getContainer()->get(Environment::class);

        // The real form factory renders the CSRF token using the real "request_stack" service.
        // Push a request with a session so CSRF token generation does not fail.
        $realRequest = new Request();
        $realRequest->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get('request_stack')->push($realRequest);
    }

    public function testFunctionsAreSafeOnlyInHtmlContext(): void
    {
        foreach ($this->crudExtension->getFunctions() as $function) {
            $this->assertSame(['html'], $function->getSafe(new ArrayExpression([], 1)), $function->getName());
        }
    }

    public function testFormStartAjax(): void
    {
        $html = $this->crudExtension->formStartAjax($this->createFormView());

        $xpath = '//form[@method="post" and @action="/url" and @data-ec-crud-toggle="ajax-form"]';
        $this->assertMatchesXpath($html, $xpath);
    }

    public function testFormStartAjaxWithAjaxOptions(): void
    {
        $html = $this->crudExtension->formStartAjax($this->createFormView(), [
            'ajax_options' => [
                'on_success' => 'a=b',
            ],
        ]);

        $xpath = '//form[@data-ec-crud-toggle="ajax-form" and @data-ec-crud-ajax-on-success="a=b"]';
        $this->assertMatchesXpath($html, $xpath);
    }

    public function testFormStartAjaxWithAttrAndAjaxOptions(): void
    {
        $html = $this->crudExtension->formStartAjax($this->createFormView(), [
            'attr' => [
                'data-custom' => 'custom',
            ],
            'ajax_options' => [
                'on_success' => 'a=b',
            ],
        ]);

        $xpath = '//form[@data-ec-crud-toggle="ajax-form" and @data-ec-crud-ajax-on-success="a=b" and @data-custom="custom"]';
        $this->assertMatchesXpath($html, $xpath);
    }

    public function testFormStartAjaxWithBadAjaxOptions(): void
    {
        $this->expectException(UndefinedOptionsException::class);
        $this->crudExtension->formStartAjax($this->createFormView(), [ // @phpstan-ignore argument.type (Bad option)
            'ajax_options' => [
                'badOption' => 'value',
            ],
        ]);
    }

    public function testFormStartAjaxWithFormStartOptions(): void
    {
        $html = $this->crudExtension->formStartAjax($this->createFormView(), [
            'method' => 'get',
        ]);

        $xpath = '//form[@method="get" and @action="/url" and @data-ec-crud-toggle="ajax-form"]';
        $this->assertMatchesXpath($html, $xpath);
    }

    /**
     * @param AjaxOptions $ajaxOptions
     */
    #[DataProvider('getTestAjaxAttributesProvider')]
    public function testAjaxAttributes(array $ajaxOptions, string $expected): void
    {
        $result = $this->crudExtension->ajaxAttributes(
            $this->environment,
            $ajaxOptions
        );

        $this->assertSame($expected, $result);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestAjaxAttributesProvider(): array
    {
        return [
            [[], ''],
            [['url' => '/url?id=a'], ' data-ec-crud-ajax-url="/url?id=a"'],
            [['url' => '/url?id=a', 'method' => 'GET'], ' data-ec-crud-ajax-url="/url?id=a" data-ec-crud-ajax-method="GET"'],
            [['body' => '<script>ValueToEscape</script>'], ' data-ec-crud-ajax-body="&lt;script&gt;ValueToEscape&lt;/script&gt;"'],
            [['cache' => true], ' data-ec-crud-ajax-cache="true"'],
            [['cache' => false], ' data-ec-crud-ajax-cache="false"'],
            [['body' => ['var1' => 'value1']], ' data-ec-crud-ajax-body="{&quot;var1&quot;:&quot;value1&quot;}"'],
        ];
    }

    public function testAjaxAttributesWithBadUpdateMode(): void
    {
        $this->expectException(InvalidOptionsException::class);
        $this->crudExtension->ajaxAttributes($this->environment, ['update_mode' => 'replace']); // @phpstan-ignore argument.type (Bad value)
    }

    public function testAjaxAttributesWithBadAjaxOptions(): void
    {
        $this->expectException(UndefinedOptionsException::class);
        $this->crudExtension->ajaxAttributes(
            $this->environment,
            ['badOption' => 'value'] // @phpstan-ignore argument.type (Bad option)
        );
    }

    public function testPaginatorLinksWithNoResult(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => [],
        ]);

        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud');

        $this->assertEmpty($result);
    }

    public function testPaginatorLinksWithOnePage(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => ['val'],
        ]);

        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud');

        $this->assertEmpty($result);
    }

    #[DataProvider('getTestPaginatorWithDefaultOptionsProvider')]
    public function testPaginatorWithDefaultOptions(int $page, string $expected): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => $page,
        ]);

        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud');

        $this->assertSame($expected, $result);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestPaginatorWithDefaultOptionsProvider(): array
    {
        return [
            [1, '<nav><ul class="ec-crud-pagination"><li class="current"><a href="/user?page=1">1</a></li><li><a href="/user?page=2">2</a></li><li><a href="/user?page=3">3</a></li><li><a href="/user?page=4">4</a></li><li class="next"><a href="/user?page=2">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [2, '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=1">‹</a></li><li><a href="/user?page=1">1</a></li><li class="current"><a href="/user?page=2">2</a></li><li><a href="/user?page=3">3</a></li><li><a href="/user?page=4">4</a></li><li><a href="/user?page=5">5</a></li><li class="next"><a href="/user?page=3">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [10, '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=9">‹</a></li><li><a href="/user?page=7">7</a></li><li><a href="/user?page=8">8</a></li><li><a href="/user?page=9">9</a></li><li class="current"><a href="/user?page=10">10</a></li><li><a href="/user?page=11">11</a></li><li><a href="/user?page=12">12</a></li><li><a href="/user?page=13">13</a></li><li class="next"><a href="/user?page=11">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [19, '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=18">‹</a></li><li><a href="/user?page=16">16</a></li><li><a href="/user?page=17">17</a></li><li><a href="/user?page=18">18</a></li><li class="current"><a href="/user?page=19">19</a></li><li><a href="/user?page=20">20</a></li><li class="next"><a href="/user?page=20">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [20, '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=19">‹</a></li><li><a href="/user?page=17">17</a></li><li><a href="/user?page=18">18</a></li><li><a href="/user?page=19">19</a></li><li class="current"><a href="/user?page=20">20</a></li></ul></nav>'],
        ];
    }

    #[DataProvider('getTestPaginatorWithMaxPagesOptionsProvider')]
    public function testPaginatorWithMaxPagesOptions(int $page, string $expected): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => $page,
        ]);

        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [
            'max_pages_before' => 4,
            'max_pages_after' => 2,
        ]);

        $this->assertSame($expected, $result);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestPaginatorWithMaxPagesOptionsProvider(): array
    {
        return [
            [1, '<nav><ul class="ec-crud-pagination"><li class="current"><a href="/user?page=1">1</a></li><li><a href="/user?page=2">2</a></li><li><a href="/user?page=3">3</a></li><li class="next"><a href="/user?page=2">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [2, '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=1">‹</a></li><li><a href="/user?page=1">1</a></li><li class="current"><a href="/user?page=2">2</a></li><li><a href="/user?page=3">3</a></li><li><a href="/user?page=4">4</a></li><li class="next"><a href="/user?page=3">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [10, '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=9">‹</a></li><li><a href="/user?page=6">6</a></li><li><a href="/user?page=7">7</a></li><li><a href="/user?page=8">8</a></li><li><a href="/user?page=9">9</a></li><li class="current"><a href="/user?page=10">10</a></li><li><a href="/user?page=11">11</a></li><li><a href="/user?page=12">12</a></li><li class="next"><a href="/user?page=11">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [19, '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=18">‹</a></li><li><a href="/user?page=15">15</a></li><li><a href="/user?page=16">16</a></li><li><a href="/user?page=17">17</a></li><li><a href="/user?page=18">18</a></li><li class="current"><a href="/user?page=19">19</a></li><li><a href="/user?page=20">20</a></li><li class="next"><a href="/user?page=20">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [20, '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=19">‹</a></li><li><a href="/user?page=16">16</a></li><li><a href="/user?page=17">17</a></li><li><a href="/user?page=18">18</a></li><li><a href="/user?page=19">19</a></li><li class="current"><a href="/user?page=20">20</a></li></ul></nav>'],
        ];
    }

    /**
     * @param 'sliding'|'elastic' $type
     */
    #[DataProvider('getTestPaginatorWithTypeOptionProvider')]
    public function testPaginatorWithTypeOption(int $page, string $type, string $expected): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => $page,
        ]);

        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [
            'type' => $type,
        ]);

        $this->assertSame($expected, $result);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestPaginatorWithTypeOptionProvider(): array
    {
        $full = static function (int $currentPage) {
            $result = '';
            for ($i = 1; $i <= 20; ++$i) {
                $class = ($i === $currentPage) ? ' class="current"' : '';
                $result .= \sprintf('<li%s><a href="/user?page=%s">%s</a></li>', $class, $i, $i);
            }

            return $result;
        };

        return [
            [1, 'sliding', '<nav><ul class="ec-crud-pagination"><li class="current"><a href="/user?page=1">1</a></li><li><a href="/user?page=2">2</a></li><li><a href="/user?page=3">3</a></li><li><a href="/user?page=4">4</a></li><li class="next"><a href="/user?page=2">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [2, 'sliding', '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=1">‹</a></li><li><a href="/user?page=1">1</a></li><li class="current"><a href="/user?page=2">2</a></li><li><a href="/user?page=3">3</a></li><li><a href="/user?page=4">4</a></li><li><a href="/user?page=5">5</a></li><li class="next"><a href="/user?page=3">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [10, 'sliding', '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=9">‹</a></li><li><a href="/user?page=7">7</a></li><li><a href="/user?page=8">8</a></li><li><a href="/user?page=9">9</a></li><li class="current"><a href="/user?page=10">10</a></li><li><a href="/user?page=11">11</a></li><li><a href="/user?page=12">12</a></li><li><a href="/user?page=13">13</a></li><li class="next"><a href="/user?page=11">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [19, 'sliding', '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=18">‹</a></li><li><a href="/user?page=16">16</a></li><li><a href="/user?page=17">17</a></li><li><a href="/user?page=18">18</a></li><li class="current"><a href="/user?page=19">19</a></li><li><a href="/user?page=20">20</a></li><li class="next"><a href="/user?page=20">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [20, 'sliding', '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=19">‹</a></li><li><a href="/user?page=17">17</a></li><li><a href="/user?page=18">18</a></li><li><a href="/user?page=19">19</a></li><li class="current"><a href="/user?page=20">20</a></li></ul></nav>'],

            [1, 'elastic', '<nav><ul class="ec-crud-pagination">'.$full(1).'<li class="next"><a href="/user?page=2">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [2, 'elastic', '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=1">‹</a></li>'.$full(2).'<li class="next"><a href="/user?page=3">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [10, 'elastic', '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=9">‹</a></li>'.$full(10).'<li class="next"><a href="/user?page=11">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [19, 'elastic', '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=18">‹</a></li>'.$full(19).'<li class="next"><a href="/user?page=20">›</a></li><li class="last"><a href="/user?page=20">»</a></li></ul></nav>'],
            [20, 'elastic', '<nav><ul class="ec-crud-pagination"><li class="first"><a href="/user?page=1">«</a></li><li class="previous"><a href="/user?page=19">‹</a></li>'.$full(20).'</ul></nav>'],
        ];
    }

    public function testPaginatorWithEmptyArrayAjaxOption(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 1,
        ]);

        $expected = '<nav><ul class="ec-crud-pagination"><li class="current"><a href="/user?page=1" data-ec-crud-toggle="ajax-link">1</a></li><li><a href="/user?page=2" data-ec-crud-toggle="ajax-link">2</a></li><li class="next"><a href="/user?page=2" data-ec-crud-toggle="ajax-link">›</a></li><li class="last"><a href="/user?page=20" data-ec-crud-toggle="ajax-link">»</a></li></ul></nav>';
        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [
            'ajax_options' => [],
            'max_pages_before' => 1,
            'max_pages_after' => 1,
        ]);

        $this->assertSame($expected, $result);
    }

    public function testPaginatorWithAjaxOption(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 1,
        ]);

        $expected = '<nav><ul class="ec-crud-pagination"><li class="current"><a href="/user?page=1" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">1</a></li><li><a href="/user?page=2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">2</a></li><li class="next"><a href="/user?page=2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">›</a></li><li class="last"><a href="/user?page=20" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">»</a></li></ul></nav>';
        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [
            'ajax_options' => [
                'update' => '#myId',
            ],
            'max_pages_before' => 1,
            'max_pages_after' => 1,
        ]);

        $this->assertSame($expected, $result);
    }

    public function testPaginatorWithAttributePageOption(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 1,
        ]);

        $expected = '<nav><ul class="ec-crud-pagination"><li class="current"><a href="/user?p=1">1</a></li><li><a href="/user?p=2">2</a></li><li class="next"><a href="/user?p=2">›</a></li><li class="last"><a href="/user?p=20">»</a></li></ul></nav>';
        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [
            'page_parameter' => 'p',
            'max_pages_before' => 1,
            'max_pages_after' => 1,
        ]);

        $this->assertSame($expected, $result);
    }

    public function testPaginatorWithAttrOptions(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 10,
        ]);

        $expected = '<nav class="navattr" data-nav="val"><ul class="ulattr ec-crud-pagination" data-ul="val"><li class="lifirstpageattr first" data-li-first="val"><a href="/user?page=1" class="afirstpageattr" data-a-first="val">«</a></li><li class="lipreviouspageattr previous"><a href="/user?page=9" class="apreviouspageattr">‹</a></li><li class="liotherpageattr"><a href="/user?page=9" class="aotherpageattr">9</a></li><li class="liccurentpageattr current"><a href="/user?page=10" class="accurentpageattr">10</a></li><li class="liotherpageattr"><a href="/user?page=11" class="aotherpageattr">11</a></li><li class="linextpageattr next"><a href="/user?page=11" class="anextpageattr">›</a></li><li class="lilastpageattr last"><a href="/user?page=20" class="alastpageattr">»</a></li></ul></nav>';
        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [
            'nav_attr' => ['class' => 'navattr', 'data-nav' => 'val'],
            'ul_attr' => ['class' => 'ulattr', 'data-ul' => 'val'],
            'li_attr' => [
                'first_page' => ['class' => 'lifirstpageattr', 'data-li-first' => 'val'],
                'previous_page' => ['class' => 'lipreviouspageattr'],
                'current_page' => ['class' => 'liccurentpageattr'],
                'next_page' => ['class' => 'linextpageattr'],
                'last_page' => ['class' => 'lilastpageattr'],
                'other_page' => ['class' => 'liotherpageattr'],
            ],
            'a_attr' => [
                'first_page' => ['class' => 'afirstpageattr', 'data-a-first' => 'val'],
                'previous_page' => ['class' => 'apreviouspageattr'],
                'current_page' => ['class' => 'accurentpageattr'],
                'next_page' => ['class' => 'anextpageattr'],
                'last_page' => ['class' => 'alastpageattr'],
                'other_page' => ['class' => 'aotherpageattr'],
            ],
            'max_pages_before' => 1,
            'max_pages_after' => 1,
        ]);

        $this->assertSame($expected, $result);
    }

    public function testPaginatorWithRenderOption(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 1,
        ]);

        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [
            'render' => 'render.html.twig',
        ]);

        $this->assertMatchesRegularExpression('/OK/', $result);
    }

    public function testPaginatorWithThemeAndBlockOptions(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 1,
        ]);

        $result = $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [
            'theme' => 'theme.html.twig',
            'block' => 'hello_world',
        ]);

        $this->assertMatchesRegularExpression('/Hello world/', $result);
    }

    public function testPaginatorWithBadOptions(): void
    {
        $this->expectException(UndefinedOptionsException::class);
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 1,
        ]);

        $this->crudExtension->paginatorLinks($this->environment, $paginator, 'user_crud', [], [ // @phpstan-ignore argument.type (Bad option)
            'bad_option' => 'bad',
        ]);
    }

    public function testCrudPaginatorLinks(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 1,
        ]);

        $crud = $this->getMockBuilder(Crud::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getListDivId', 'getPaginator', 'getRouteName', 'getRouteParameters'])
            ->getMock(); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)
        /** @var MockObject $crudMock */
        $crudMock = $crud;
        $crudMock->expects($this->once())->method('getListDivId')->willReturn('myId');
        $crudMock->expects($this->exactly(2))->method('getPaginator')->willReturn($paginator);
        $crudMock->expects($this->once())->method('getRouteName')->willReturn('user_crud');
        $crudMock->expects($this->once())->method('getRouteParameters')->willReturn([]);

        $expected = '<nav><ul class="ec-crud-pagination"><li class="current"><a href="/user?page=1" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">1</a></li><li><a href="/user?page=2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">2</a></li><li class="next"><a href="/user?page=2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">›</a></li><li class="last"><a href="/user?page=20" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">»</a></li></ul></nav>';
        $result = $this->crudExtension->crudPaginatorLinks($this->environment, $crud, [
            'max_pages_before' => 1,
            'max_pages_after' => 1,
        ]);

        $this->assertSame($expected, $result);
    }

    public function testCrudPaginatorLinksWithAjaxOptionsInConfiguration(): void
    {
        $paginator = new ArrayPaginator([
            'max_per_page' => 5,
            'data' => range(1, 100),
            'page' => 1,
        ]);

        $crud = $this->getMockBuilder(Crud::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getListDivId', 'getPaginator', 'getRouteName', 'getRouteParameters', 'getTwigFunctionConfiguration'])
            ->getMock(); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)
        /** @var MockObject $crudMock */
        $crudMock = $crud;
        $crudMock->method('getListDivId')->willReturn('myId');
        $crudMock->method('getPaginator')->willReturn($paginator);
        $crudMock->method('getRouteName')->willReturn('user_crud');
        $crudMock->method('getRouteParameters')->willReturn([]);
        $crudMock->method('getTwigFunctionConfiguration')->willReturnCallback(static fn (string $function): array => match ($function) {
            'crud_paginator_links' => ['ajax_options' => ['update_mode' => 'append']],
            default => [],
        });

        // The Ajax options of the configuration are kept, with the default "update" option
        $expected = '<nav><ul class="ec-crud-pagination"><li class="current"><a href="/user?page=1" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId" data-ec-crud-ajax-update-mode="append">1</a></li><li><a href="/user?page=2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId" data-ec-crud-ajax-update-mode="append">2</a></li><li class="next"><a href="/user?page=2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId" data-ec-crud-ajax-update-mode="append">›</a></li><li class="last"><a href="/user?page=20" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId" data-ec-crud-ajax-update-mode="append">»</a></li></ul></nav>';
        $result = $this->crudExtension->crudPaginatorLinks($this->environment, $crud, [
            'max_pages_before' => 1,
            'max_pages_after' => 1,
        ]);

        $this->assertSame($expected, $result);
    }

    /**
     * The CRUD reads the "page" parameter: the "page_parameter" of the configuration of "paginator_links" is not used.
     */
    public function testCrudPaginatorLinksIgnoresPageParameterOfPaginatorLinksConfiguration(): void
    {
        $crudExtension = new CrudExtension(
            self::getContainer()->get('twig.form.renderer'),
            '@EcommitCrud/Theme/base.html.twig',
            '@EcommitCrud/IconTheme/base.html.twig',
            ['paginator_links' => ['page_parameter' => 'p']],
        );

        $result = $crudExtension->crudPaginatorLinks($this->environment, $this->createCrudWithPaginator(), ['max_pages_before' => 1, 'max_pages_after' => 1]);

        $this->assertStringContainsString('href="/user?page=2"', $result);
        $this->assertStringNotContainsString('?p=', $result);
    }

    public function testCrudPaginatorLinksWithPageParameter(): void
    {
        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessage('The "page_parameter" option cannot be changed in "crud_paginator_links"');

        $this->crudExtension->crudPaginatorLinks($this->environment, $this->createCrudWithPaginator(), ['page_parameter' => 'p']);
    }

    private function createCrudWithPaginator(): Crud
    {
        $crud = $this->getMockBuilder(Crud::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getListDivId', 'getPaginator', 'getRouteName', 'getRouteParameters', 'getTwigFunctionConfiguration'])
            ->getMock(); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)
        /** @var MockObject $crudMock */
        $crudMock = $crud;
        $crudMock->method('getListDivId')->willReturn('myId');
        $crudMock->method('getPaginator')->willReturn(new ArrayPaginator(['max_per_page' => 5, 'data' => range(1, 100), 'page' => 1]));
        $crudMock->method('getRouteName')->willReturn('user_crud');
        $crudMock->method('getRouteParameters')->willReturn([]);
        $crudMock->method('getTwigFunctionConfiguration')->willReturn([]);

        return $crud;
    }

    public function testCrudPaginatorLinksWithoutPaginator(): void
    {
        $crud = $this->getMockBuilder(Crud::class)
            ->disableOriginalConstructor()
            ->getMock(); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The paginator is not defined');
        $this->crudExtension->crudPaginatorLinks($this->environment, $crud);
    }

    public function testThColumnNotDisplayed(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column4', $this->createCrud());
        $this->assertSame('', $html);
    }

    public function testThColumnNotSortable(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column3', $this->createCrud());
        $this->assertSame('<th class="ec-crud-th ec-crud-th-not-sortable">label3</th>', $html);
    }

    public function testThColumnSortableNotActive(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column2', $this->createCrud());
        $this->assertSame('<th class="ec-crud-th ec-crud-th-sortable-not-active"><a href="/user?sort=column2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">label2</a></th>', $html);
    }

    public function testThColumnSortableActiveAsc(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column1', $this->createCrud());
        $this->assertSame('<th class="ec-crud-th ec-crud-th-sortable-active-asc"><a href="/user?sort=column1&amp;sort-direction=DESC" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">label1 <i>^</i></a></th>', $html);
    }

    public function testThColumnSortableActiveDesc(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column1', $this->createCrud('column1', \SortDirection::Descending));
        $this->assertSame('<th class="ec-crud-th ec-crud-th-sortable-active-desc"><a href="/user?sort=column1&amp;sort-direction=ASC" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">label1 <i>v</i></a></th>', $html);
    }

    public function testThWithAjaxOptions(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column2', $this->createCrud(), [
            'ajax_options' => [
                'update' => '#div2',
            ],
        ]);
        $this->assertSame('<th class="ec-crud-th ec-crud-th-sortable-not-active"><a href="/user?sort=column2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#div2">label2</a></th>', $html);
    }

    public function testThWithLabel(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column2', $this->createCrud(), [
            'label' => 'My label',
        ]);
        $this->assertSame('<th class="ec-crud-th ec-crud-th-sortable-not-active"><a href="/user?sort=column2" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">My label</a></th>', $html);
    }

    #[DataProvider('getTestThWithAttrOptionsProvider')]
    public function testThWithAttrOptions(string $columnId, string $sort, \SortDirection $sortDirection, string $expected): void
    {
        $html = $this->crudExtension->th($this->environment, $columnId, $this->createCrud($sort, $sortDirection), [
            'th_attr' => [
                'not_sortable' => ['class' => 'a', 'data-a' => 'val'],
                'sortable_active_asc' => ['class' => 'b', 'data-b' => 'val'],
                'sortable_active_desc' => ['class' => 'c', 'data-c' => 'val'],
                'sortable_not_active' => ['class' => 'd', 'data-d' => 'val'],
            ],
            'a_attr' => [
                'sortable_active_asc' => ['class' => 'e', 'data-e' => 'val'],
                'sortable_active_desc' => ['class' => 'f', 'data-f' => 'val'],
                'sortable_not_active' => ['class' => 'g', 'data-g' => 'val'],
            ],
        ]);

        $this->assertSame($expected, $html);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestThWithAttrOptionsProvider(): array
    {
        return [
            ['column3', 'column1', \SortDirection::Ascending, '<th class="a ec-crud-th ec-crud-th-not-sortable" data-a="val">label3</th>'],
            ['column1', 'column1', \SortDirection::Ascending, '<th class="b ec-crud-th ec-crud-th-sortable-active-asc" data-b="val"><a href="/user?sort=column1&amp;sort-direction=DESC" class="e" data-e="val" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">label1 <i>^</i></a></th>'],
            ['column1', 'column1', \SortDirection::Descending, '<th class="c ec-crud-th ec-crud-th-sortable-active-desc" data-c="val"><a href="/user?sort=column1&amp;sort-direction=ASC" class="f" data-f="val" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">label1 <i>v</i></a></th>'],
            ['column2', 'column1', \SortDirection::Ascending, '<th class="d ec-crud-th ec-crud-th-sortable-not-active" data-d="val"><a href="/user?sort=column2" class="g" data-g="val" data-ec-crud-toggle="ajax-link" data-ec-crud-ajax-update="#myId">label2</a></th>'],
        ];
    }

    public function testThWithRenderOption(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column1', $this->createCrud(), [
            'render' => 'render.html.twig',
        ]);

        $this->assertMatchesRegularExpression('/OK/', $html);
    }

    public function testThWithThemeAndBlockOptions(): void
    {
        $html = $this->crudExtension->th($this->environment, 'column1', $this->createCrud(), [
            'theme' => 'theme.html.twig',
            'block' => 'hello_world',
        ]);

        $this->assertMatchesRegularExpression('/Hello world/', $html);
    }

    public function testThWithBadOptions(): void
    {
        $this->expectException(UndefinedOptionsException::class);
        $this->crudExtension->th($this->environment, 'column1', $this->createCrud(), [ // @phpstan-ignore argument.type (Bad option)
            'bad_option' => 'bad',
        ]);
    }

    public function testTdColumnNotDisplayed(): void
    {
        $html = $this->crudExtension->td($this->environment, 'column4', $this->createCrud(), 'value4');
        $this->assertSame('', $html);
    }

    public function testTdWithEscape(): void
    {
        $html = $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1 é&>"');
        $this->assertSame('<td>value1 é&amp;&gt;&quot;</td>', $html);
    }

    public function testTdWithoutEscape(): void
    {
        $html = $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1 é&', [
            'escape' => false,
        ]);
        $this->assertSame('<td>value1 é&</td>', $html);
    }

    public function testBooleanAttributes(): void
    {
        // Like the Symfony form themes: "true" displays the name of the attribute, "false" omits the attribute
        $html = $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [
            'td_attr' => ['hidden' => true, 'data-a' => false, 'class' => 'a'],
        ]);
        $this->assertSame('<td hidden="hidden" class="a">value1</td>', $html);
    }

    #[DataProvider('getTestValidAttributeNameProvider')]
    public function testValidAttributeName(string $name): void
    {
        $html = $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [
            'td_attr' => [$name => 'val&"', 'class' => 'a'],
        ]);
        $this->assertSame('<td '.$name.'="val&amp;&quot;" class="a">value1</td>', $html);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestValidAttributeNameProvider(): array
    {
        return [
            ['title'],
            ['data-my_attr.1'],
            ['xlink:href'],
            [':class'],
            ['@click.prevent'],
            ['x-on:click'],
            ['[value]'],
            ['data-é'],
        ];
    }

    #[DataProvider('getTestInvalidAttributeNameIsIgnoredProvider')]
    public function testInvalidAttributeNameIsIgnored(string $name): void
    {
        $html = $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [
            'td_attr' => [$name => 'val', 'class' => 'a'],
        ]);
        $this->assertSame('<td class="a">value1</td>', $html);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestInvalidAttributeNameIsIgnoredProvider(): array
    {
        return [
            [''],
            ['onmouseover=alert(1) x'],
            ['x onmouseover'],
            ["x\tonmouseover"],
            ["x\fonmouseover"],
            ["title\n"],
            ['x/onmouseover'],
            ['x=1'],
            ['x"'],
            ["x'"],
            ['x>'],
            ['<x'],
            ["x\0"],
        ];
    }

    public function testRepeatedValuesString(): void
    {
        $td = fn (string $columnId, mixed $value, array $options = []) => $this->crudExtension->td($this->environment, $columnId, $this->createCrud(), $value, array_merge([
            'repeated_values_string' => 'Bis',
        ], $options));
        $value = 'value1 é&>"';

        // First value
        $this->assertSame('<td>value1 é&amp;&gt;&quot;</td>', $td('column1', $value, ['repeated_values_string' => '"']));

        // Repeated value
        $this->assertSame('<td title="value1 é&amp;&gt;&quot;">Bis</td>', $td('column1', $value));

        // Other column
        $this->assertSame('<td>value1 é&amp;&gt;&quot;</td>', $td('column2', $value));
        $this->assertSame('<td title="value1 é&amp;&gt;&quot;">Bis</td>', $td('column2', $value));

        // Repeated value with markup
        $this->assertSame('<td title="value1 é&amp;&gt;&quot;">Bis</td>', $td('column1', new Markup($value, 'UTF-8')));

        // Repeated value with "title" attribute
        $this->assertSame('<td title="Repeated">Bis</td>', $td('column1', $value, ['td_attr' => ['title' => 'Repeated']]));

        // Not repeated value
        $this->assertSame('<td>value2 é&amp;&gt;&quot;</td>', $td('column1', 'value2 é&>"'));

        // Markup: not escaped, like without "repeated_values_string"
        $this->assertSame('<td><b>value3</b></td>', $td('column1', new Markup('<b>value3</b>', 'UTF-8')));

        // Empty values
        $this->assertSame(['<td></td>', '<td></td>'], [$td('column1', ''), $td('column1', '')]);

        // Bootstrap 5 theme: tooltip (Bootstrap 5 syntax)
        $bootstrap5 = ['theme' => '@EcommitCrud/Theme/bootstrap5.html.twig'];
        $this->assertSame('<td>value4</td>', $td('column3', 'value4', $bootstrap5));
        $this->assertSame('<td data-bs-toggle="tooltip" title="value4">Bis</td>', $td('column3', 'value4', $bootstrap5));
    }

    public function testRepeatedValuesStringIsResetBetweenRequests(): void
    {
        $td = fn () => $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [
            'repeated_values_string' => 'Bis',
        ]);

        $this->assertSame('<td>value1</td>', $td());
        $this->assertSame('<td title="value1">Bis</td>', $td());

        // Worker mode: the services are reset between requests
        /** @var ResetInterface $servicesResetter */
        $servicesResetter = self::getContainer()->get('services_resetter');
        $servicesResetter->reset();
        $this->assertSame('<td>value1</td>', $td());
    }

    public function testTdWithAttrOptions(): void
    {
        $html = $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [
            'td_attr' => ['class' => 'a', 'data-a' => 'val'],
        ]);
        $this->assertSame('<td class="a" data-a="val">value1</td>', $html);
    }

    public function testTdWithRenderOption(): void
    {
        $html = $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [
            'render' => 'render.html.twig',
        ]);

        $this->assertMatchesRegularExpression('/OK/', $html);
    }

    public function testTdWithThemeAndBlockOptions(): void
    {
        $html = $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [
            'theme' => 'theme.html.twig',
            'block' => 'hello_world',
        ]);

        $this->assertMatchesRegularExpression('/Hello world/', $html);
    }

    public function testTdWithBadOptions(): void
    {
        $this->expectException(UndefinedOptionsException::class);
        $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [ // @phpstan-ignore argument.type (Bad option)
            'bad_option' => 'bad',
        ]);
    }

    public function testTdWithNullAttrOption(): void
    {
        // Like the other "*_attr" options: null is refused (the theme merges attributes into this option)
        $this->expectException(InvalidOptionsException::class);
        $this->crudExtension->td($this->environment, 'column1', $this->createCrud(), 'value1', [ // @phpstan-ignore argument.type (Bad option)
            'td_attr' => null,
        ]);
    }

    protected function createCrud(string $sort = 'column1', \SortDirection $sortDirection = \SortDirection::Ascending): Crud
    {
        $columns = [
            'column1' => new CrudColumn(['id' => 'column1', 'alias' => 'alias1', 'label' => 'label1']),
            'column2' => new CrudColumn(['id' => 'column2', 'alias' => 'alias2', 'label' => 'label2', 'displayed_by_default' => false]),
            'column3' => new CrudColumn(['id' => 'column3', 'alias' => 'alias3', 'label' => 'label3', 'sortable' => false]),
            'column4' => new CrudColumn(['id' => 'column4', 'alias' => 'alias4', 'label' => 'label4']),
        ];
        $crudSession = new CrudSession(
            10,
            [
                'column1',
                'column2',
                'column3',
            ],
            $sort,
            $sortDirection,
        );

        $crud = $this->getMockBuilder(Crud::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getSessionName', 'getListDivId', 'getRouteName', 'getRouteParameters', 'getSessionValues', 'getColumn'])
            ->getMock(); // @phpstan-ignore method.unresolvableReturnType (Final class, see BypassFinals)
        /** @var MockObject $crudMock */
        $crudMock = $crud;
        $crudMock->expects($this->any())->method('getSessionName')->willReturn('sessionName');
        $crudMock->expects($this->any())->method('getListDivId')->willReturn('myId');
        $crudMock->expects($this->any())->method('getRouteName')->willReturn('user_crud');
        $crudMock->expects($this->any())->method('getRouteParameters')->willReturn([]);
        $crudMock->expects($this->any())->method('getSessionValues')->willReturn($crudSession);
        $crudMock->expects($this->any())->method('getColumn')->willReturnCallback(static fn (string $columnId) => $columns[$columnId]);

        return $crud;
    }

    protected function createFormView(): FormView
    {
        $builder = $this->formFactory->createBuilder(FormType::class, null, [
            'action' => '/url',
            'method' => 'POST',
            'csrf_protection' => false,
        ]);

        return $builder->getForm()->createView();
    }

    protected function assertMatchesXpath(?string $html, string $expression, int $count = 1): void
    {
        $crawler = new Crawler($html);
        $this->assertCount($count, $crawler->filterXPath($expression));
    }
}
