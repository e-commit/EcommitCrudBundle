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

namespace Ecommit\CrudBundle\Twig;

use Ecommit\CrudBundle\Crud\Crud;
use Ecommit\Paginator\PaginatorInterface;
use Symfony\Component\Form\FormRendererInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/**
 * @phpstan-type HtmlAttributes array<string, scalar|\Stringable|null>
 * @phpstan-type AjaxOptions array{
 *     url?: string|null,
 *     update?: string|null,
 *     update_mode?: 'update'|'before'|'after'|'prepend'|'append'|null,
 *     on_before_send?: string|array<mixed>|null,
 *     on_success?: string|array<mixed>|null,
 *     on_error?: string|array<mixed>|null,
 *     on_complete?: string|array<mixed>|null,
 *     method?: string|null,
 *     query?: string|array<mixed>|null,
 *     body?: string|array<mixed>|null,
 *     cache?: bool|null,
 *     options?: array<string, mixed>|null,
 * }
 * @phpstan-type AjaxResolvedOptions array{
 *     url: string|null,
 *     update: string|null,
 *     update_mode: 'update'|'before'|'after'|'prepend'|'append'|null,
 *     on_before_send: string|array<mixed>|null,
 *     on_success: string|array<mixed>|null,
 *     on_error: string|array<mixed>|null,
 *     on_complete: string|array<mixed>|null,
 *     method: string|null,
 *     query: string|array<mixed>|null,
 *     body: string|array<mixed>|null,
 *     cache: bool|null,
 *     options: array<string, mixed>|null,
 * }
 * @phpstan-type PaginatorLinksOptions array{
 *     ajax_options?: AjaxOptions|null,
 *     page_parameter?: string,
 *     type?: 'sliding'|'elastic',
 *     max_pages_before?: int,
 *     max_pages_after?: int,
 *     nav_attr?: HtmlAttributes,
 *     ul_attr?: HtmlAttributes,
 *     li_attr?: array<'first_page'|'previous_page'|'current_page'|'next_page'|'last_page'|'other_page', HtmlAttributes>,
 *     a_attr?: array<'first_page'|'previous_page'|'current_page'|'next_page'|'last_page'|'other_page', HtmlAttributes>,
 *     render?: string|null,
 *     theme?: string,
 *     block?: string,
 * }
 * @phpstan-type PaginatorLinksResolvedOptions array{
 *     ajax_options: AjaxOptions|null,
 *     page_parameter: string,
 *     type: 'sliding'|'elastic',
 *     max_pages_before: int,
 *     max_pages_after: int,
 *     nav_attr: HtmlAttributes,
 *     ul_attr: HtmlAttributes,
 *     li_attr: array<'first_page'|'previous_page'|'current_page'|'next_page'|'last_page'|'other_page', HtmlAttributes>,
 *     a_attr: array<'first_page'|'previous_page'|'current_page'|'next_page'|'last_page'|'other_page', HtmlAttributes>,
 *     render: string|null,
 *     theme: string,
 *     block: string,
 * }
 * @phpstan-type CrudThOptions array{
 *     ajax_options?: AjaxOptions|null,
 *     label?: string|TranslatableInterface|Markup|null,
 *     th_attr?: array<'not_sortable'|'sortable_active_asc'|'sortable_active_desc'|'sortable_not_active', HtmlAttributes>,
 *     a_attr?: array<'sortable_active_asc'|'sortable_active_desc'|'sortable_not_active', HtmlAttributes>,
 *     render?: string|null,
 *     theme?: string,
 *     block?: string,
 * }
 * @phpstan-type CrudThResolvedOptions array{
 *     ajax_options: AjaxOptions|null,
 *     label: string|TranslatableInterface|Markup|null,
 *     th_attr: array<'not_sortable'|'sortable_active_asc'|'sortable_active_desc'|'sortable_not_active', HtmlAttributes>,
 *     a_attr: array<'sortable_active_asc'|'sortable_active_desc'|'sortable_not_active', HtmlAttributes>,
 *     render: string|null,
 *     theme: string,
 *     block: string,
 * }
 * @phpstan-type CrudTdOptions array{
 *     escape?: bool,
 *     repeated_values_string?: string|null,
 *     td_attr?: HtmlAttributes,
 *     render?: string|null,
 *     theme?: string,
 *     block?: string,
 * }
 * Options of crud_td in the configuration (of the application or of a CRUD): without "escape" (security)
 * @phpstan-type CrudTdConfigurationOptions array{
 *     repeated_values_string?: string|null,
 *     td_attr?: HtmlAttributes,
 *     render?: string|null,
 *     theme?: string,
 *     block?: string,
 * }
 * @phpstan-type CrudTdResolvedOptions array{
 *     escape: bool,
 *     repeated_values_string: string|null,
 *     td_attr: HtmlAttributes,
 *     render: string|null,
 *     theme: string,
 *     block: string,
 * }
 * @phpstan-type CrudDisplaySettingsOptions array{
 *     modal?: bool,
 *     render?: string|null,
 *     theme?: string,
 *     block?: string,
 * }
 * @phpstan-type CrudDisplaySettingsResolvedOptions array{
 *     modal: bool,
 *     render: string|null,
 *     theme: string,
 *     block: string,
 * }
 * @phpstan-type CrudSearchFormStartOptions array{
 *     ajax_options?: AjaxOptions,
 *     form_attr?: HtmlAttributes,
 *     render?: string|null,
 *     theme?: string,
 *     block?: string,
 * }
 * @phpstan-type CrudSearchFormStartResolvedOptions array{
 *     ajax_options: AjaxOptions,
 *     form_attr: HtmlAttributes,
 *     render: string|null,
 *     theme: string,
 *     block: string,
 * }
 * @phpstan-type CrudSearchFormSubmitOptions array{
 *     button_attr?: HtmlAttributes,
 *     render?: string|null,
 *     theme?: string,
 *     block?: string,
 * }
 * @phpstan-type CrudSearchFormSubmitResolvedOptions array{
 *     button_attr: HtmlAttributes,
 *     render: string|null,
 *     theme: string,
 *     block: string,
 * }
 * @phpstan-type CrudSearchFormResetOptions array{
 *     ajax_options?: AjaxOptions,
 *     button_attr?: HtmlAttributes,
 *     render?: string|null,
 *     theme?: string,
 *     block?: string,
 * }
 * @phpstan-type CrudSearchFormResetResolvedOptions array{
 *     ajax_options: AjaxOptions,
 *     button_attr: HtmlAttributes,
 *     render: string|null,
 *     theme: string,
 *     block: string,
 * }
 * @phpstan-type TwigFunctionsConfiguration array{
 *     crud_paginator_links?: PaginatorLinksOptions,
 *     crud_th?: CrudThOptions,
 *     crud_td?: CrudTdConfigurationOptions,
 *     crud_display_settings?: CrudDisplaySettingsOptions,
 *     crud_search_form_start?: CrudSearchFormStartOptions,
 *     crud_search_form_submit?: CrudSearchFormSubmitOptions,
 *     crud_search_form_reset?: CrudSearchFormResetOptions,
 * }
 *
 * @internal Use the Twig functions
 */
final class CrudExtension extends AbstractExtension implements ResetInterface
{
    /**
     * Twig functions whose default options can be defined in the configuration of the application. In the options of a CRUD:
     * the same functions, except "paginator_links".
     */
    public const CONFIGURABLE_FUNCTIONS = [
        'paginator_links',
        'crud_paginator_links',
        'crud_th',
        'crud_td',
        'crud_display_settings',
        'crud_search_form_start',
        'crud_search_form_submit',
        'crud_search_form_reset',
    ];

    /**
     * @var array<string, array<string, string>>
     */
    private array $lastTdValues = [];

    /**
     * @param array<string, array<string, mixed>> $configuration
     */
    public function __construct(private FormRendererInterface $formRenderer, private string $theme, private string $iconTheme, private array $configuration)
    {
    }

    /**
     * Called between requests in worker mode (FrankenPHP, RoadRunner, Swoole...).
     */
    public function reset(): void
    {
        $this->lastTdValues = [];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'paginator_links',
                [$this, 'paginatorLinks'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'crud_paginator_links',
                [$this, 'crudPaginatorLinks'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'crud_th',
                [$this, 'th'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'crud_td',
                [$this, 'td'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'crud_display_settings',
                [$this, 'displaySettings'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'crud_search_form_start',
                [$this, 'searchFormStart'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'crud_search_form_submit',
                [$this, 'searchFormSubmit'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'crud_search_form_reset',
                [$this, 'searchFormReset'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'form_start_ajax',
                [$this, 'formStartAjax'],
                ['is_safe' => ['html']]
            ),
            new TwigFunction(
                'ajax_attributes',
                [$this, 'ajaxAttributes'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
            new TwigFunction(
                'crud_icon',
                [$this, 'crudIcon'],
                [
                    'needs_environment' => true,
                    'is_safe' => ['html'],
                ]
            ),
        ];
    }

    /**
     * Displays links paginator.
     *
     * @param PaginatorInterface<*, *, *> $paginator
     * @param string                $routeName       Route name
     * @param array<string, mixed>  $routeParameters Route parameters
     * @param PaginatorLinksOptions $options         Options:
     *                                               * ajax_options: Ajax Options. If null, Ajax is not used. Default: null
     *                                               * page_parameter: Name of the page parameter in the URL. Default: page
     *                                               * type: Type of links paginator: elastic (all links) or sliding. Default: sliding
     *                                               * max_pages_before: Max links before current page (only if sliding type is used). Default: 3
     *                                               * max_pages_after: Max links after current page (only if sliding type is used). Default: 3
     *                                               * nav_attr: "nav" attributes
     *                                               * ul_attr: "ul" attributes
     *                                               * li_attr: "li" attributes for each page type (sub arrays: first_page, previous_page, current_page, next_page, last_page, other_page)
     *                                               * a_attr: "a" attributes for each page type (sub arrays: first_page, previous_page, current_page, next_page, last_page, other_page)
     *                                               * render: Template used for generation without the default process. If null, default process is used
     *                                               * theme: Theme used. Default: theme of the bundle configuration
     *                                               * block: Twig block used. Default: paginator_links
     */
    public function paginatorLinks(Environment $environment, PaginatorInterface $paginator, string $routeName, array $routeParameters = [], array $options = []): string
    {
        return $this->renderPaginatorLinks($environment, $paginator, $routeName, $routeParameters, $options, null);
    }

    /**
     * @param PaginatorInterface<*, *, *> $paginator
     * @param array<string, mixed>  $routeParameters
     * @param PaginatorLinksOptions $options
     * @param string|null           $defaultAjaxUpdate Default value of the "update" Ajax option. If not null, Ajax is always used
     */
    private function renderPaginatorLinks(Environment $environment, PaginatorInterface $paginator, string $routeName, array $routeParameters, array $options, ?string $defaultAjaxUpdate): string
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'ajax_options' => null,
            'page_parameter' => 'page',
            'type' => 'sliding',
            'max_pages_before' => 3,
            'max_pages_after' => 3,
            'nav_attr' => [],
            'ul_attr' => [],
            'render' => null,
            'theme' => $this->theme,
            'block' => 'paginator_links',
        ]);
        $this->setRenderAllowedTypes($resolver);
        $resolver->setOptions('li_attr', static function (OptionsResolver $liResolver): void {
            $liResolver->setDefaults([
                'first_page' => [],
                'previous_page' => [],
                'current_page' => [],
                'next_page' => [],
                'last_page' => [],
                'other_page' => [],
            ]);
            foreach (['first_page', 'previous_page', 'current_page', 'next_page', 'last_page', 'other_page'] as $option) {
                $liResolver->setAllowedTypes($option, 'array');
            }
        });
        $resolver->setOptions('a_attr', function (OptionsResolver $aResolver, Options $parent): void {
            $aResolver->setDefaults([
                'first_page' => [],
                'previous_page' => [],
                'current_page' => [],
                'next_page' => [],
                'last_page' => [],
                'other_page' => [],
            ]);
            foreach (['first_page', 'previous_page', 'current_page', 'next_page', 'last_page', 'other_page'] as $option) {
                $aResolver->setAllowedTypes($option, 'array');
                $aResolver->addNormalizer($option, function (Options $options, array $value) use ($parent): array {
                    /** @var AjaxOptions|null $ajaxOptions */
                    $ajaxOptions = $parent['ajax_options'];
                    if (null !== $ajaxOptions) {
                        return array_merge(
                            $value,
                            ['data-ec-crud-toggle' => 'ajax-link'],
                            $this->getAjaxAttributes($this->validateAjaxOptions($ajaxOptions)),
                        );
                    }

                    return $value;
                });
            }
        });
        $resolver->setAllowedTypes('ajax_options', ['null', 'array']);
        if (null !== $defaultAjaxUpdate) {
            // After the merge with the configurations (see buildOptions): their Ajax options are kept
            $resolver->addNormalizer('ajax_options', static function (Options $options, ?array $value) use ($defaultAjaxUpdate): array {
                if (!isset($value['update'])) {
                    $value['update'] = $defaultAjaxUpdate;
                }

                return $value;
            });
        }
        $resolver->setAllowedTypes('page_parameter', 'string');
        $resolver->setAllowedTypes('nav_attr', 'array');
        $resolver->setAllowedTypes('ul_attr', 'array');
        $resolver->setAllowedTypes('max_pages_before', 'int');
        $resolver->setAllowedTypes('max_pages_after', 'int');
        $resolver->setAllowedValues('type', ['sliding', 'elastic']);
        /** @var PaginatorLinksResolvedOptions $options */
        $options = $resolver->resolve($this->buildOptions('paginator_links', $options));

        if ($options['render']) {
            return $environment->render($options['render'], [
                'paginator' => $paginator,
                'route_name' => $routeName,
                'route_parameters' => $routeParameters,
                'options' => $options,
            ]);
        }

        $pages = [
            'first' => (1 !== $paginator->getPage()) ? 1 : null,
            'previous' => (1 !== $paginator->getPage()) ? $paginator->getPreviousPage() : null,
            'before_current' => [],
            'current' => $paginator->getPage(),
            'after_current' => [],
            'next' => ($paginator->getPage() !== $paginator->getLastPage()) ? $paginator->getNextPage() : null,
            'last' => ($paginator->getPage() !== $paginator->getLastPage()) ? $paginator->getLastPage() : null,
        ];

        // Pages before the current page
        $limit = ('sliding' === $options['type']) ? $paginator->getPage() - $options['max_pages_before'] : 1;
        for ($page = $limit; $page < $paginator->getPage(); ++$page) {
            if ($page <= $paginator->getLastPage() && $page >= $paginator->getFirstPage()) {
                $pages['before_current'][] = $page;
            }
        }

        // Pages after the current page
        $limit = ('sliding' === $options['type']) ? $paginator->getPage() + $options['max_pages_after'] : $paginator->getLastPage();
        for ($page = $paginator->getPage() + 1; $page <= $limit; ++$page) {
            if ($page <= $paginator->getLastPage() && $page >= $paginator->getFirstPage()) {
                $pages['after_current'][] = $page;
            }
        }

        return $this->renderBlock($environment, $options['theme'], $options['block'], array_merge($options, [
            'paginator' => $paginator,
            'pages' => $pages,
            'route_name' => $routeName,
            'route_parameters' => $routeParameters,
            'options' => $options,
        ]));
    }

    /**
     * Displays CRUD links paginator.
     *
     * @see CrudExtension::paginatorLinks()
     *
     * @param PaginatorLinksOptions $options Options: see "paginatorLinks" method, except:
     *                                       * ajax_options: Ajax options. Ajax is always used: by default, the list of the CRUD is updated
     *                                       * page_parameter: cannot be changed (the CRUD reads the "page" parameter)
     */
    public function crudPaginatorLinks(Environment $environment, Crud $crud, array $options = []): string
    {
        if (!$crud->getPaginator()) {
            throw new \Exception('The paginator is not defined');
        }

        /** @var PaginatorLinksOptions $options */
        $options = $this->buildOptions('crud_paginator_links', $options, $crud);
        if ('page' !== ($options['page_parameter'] ?? 'page')) {
            throw new InvalidOptionsException('The "page_parameter" option cannot be changed in "crud_paginator_links": the CRUD reads the "page" parameter of the URL.');
        }
        // The "page_parameter" of the configuration of "paginator_links" (for the other paginators) is not used
        $options['page_parameter'] = 'page';

        return $this->renderPaginatorLinks($environment, $crud->getPaginator(), $crud->getRouteName(), $crud->getRouteParameters(), $options, '#'.$crud->getListDivId());
    }

    /**
     * Displays CRUD th tag.
     *
     * @param string        $columnId Column to display
     * @param CrudThOptions $options  Options:
     *                                * ajax_options: Ajax options. Ajax is always used: by default, the list of the CRUD is updated
     *                                * label: Th label. If null, CRUD configuration is used
     *                                * th_attr: "th" attributes
     *                                * a_attr: "a" attributes
     *                                * render: Template used for generation without the default process. If null, default process is used
     *                                * theme: Theme used. Default: theme of the bundle configuration
     *                                * block: Twig block used. Default: th
     */
    public function th(Environment $environment, string $columnId, Crud $crud, array $options = []): string
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'ajax_options' => null,
            'label' => null,
            'render' => null,
            'theme' => $this->theme,
            'block' => 'th',
        ]);
        $this->setRenderAllowedTypes($resolver);
        $resolver->setOptions('th_attr', static function (OptionsResolver $thResolver): void {
            $thResolver->setDefaults([
                'not_sortable' => [],
                'sortable_active_asc' => [],
                'sortable_active_desc' => [],
                'sortable_not_active' => [],
            ]);
            foreach (['not_sortable', 'sortable_active_asc', 'sortable_active_desc', 'sortable_not_active'] as $option) {
                $thResolver->setAllowedTypes($option, 'array');
            }
        });
        $resolver->setOptions('a_attr', function (OptionsResolver $aResolver, Options $parent): void {
            $aResolver->setDefaults([
                'sortable_active_asc' => [],
                'sortable_active_desc' => [],
                'sortable_not_active' => [],
            ]);
            foreach (['sortable_active_asc', 'sortable_active_desc', 'sortable_not_active'] as $option) {
                $aResolver->setAllowedTypes($option, 'array');
                $aResolver->addNormalizer($option, function (Options $options, array $value) use ($parent): array {
                    /** @var AjaxOptions|null $ajaxOptions */
                    $ajaxOptions = $parent['ajax_options'];
                    if (null !== $ajaxOptions) {
                        return array_merge(
                            $value,
                            ['data-ec-crud-toggle' => 'ajax-link'],
                            $this->getAjaxAttributes($this->validateAjaxOptions($ajaxOptions)),
                        );
                    }

                    return $value;
                });
            }
        });
        $resolver->setAllowedTypes('ajax_options', ['null', 'array']);
        $resolver->addNormalizer('ajax_options', static function (Options $options, ?array $value) use ($crud): array {
            if (!isset($value['update'])) {
                $value['update'] = '#'.$crud->getListDivId();
            }

            return $value;
        });
        $resolver->setAllowedTypes('label', ['null', 'string', TranslatableInterface::class, Markup::class]);
        /** @var CrudThResolvedOptions $options */
        $options = $resolver->resolve($this->buildOptions('crud_th', $options, $crud));

        // If the column is not to be shown, returns empty
        $sessionValues = $crud->getSessionValues();
        if (!\in_array($columnId, $sessionValues->getDisplayedColumns())) {
            return '';
        }
        $column = $crud->getColumn($columnId);

        if ($options['render']) {
            return $environment->render($options['render'], [
                'column' => $column,
                'crud' => $crud,
                'options' => $options,
            ]);
        }

        // If the label was not defined, we take default label
        $label = $options['label'];
        if (null === $label) {
            $label = $column->getLabel();
        }

        return $this->renderBlock($environment, $options['theme'], $options['block'], array_merge($options, [
            'column' => $column,
            'crud' => $crud,
            'options' => $options,
            'label' => $label,
            'translate_label' => !$label instanceof Markup,
        ]));
    }

    /**
     * Displays CRUD td tag.
     *
     * @param string        $columnId Column to display
     * @param CrudTdOptions $options  Options:
     *                                * escape: Escape or not value. Default: true
     *                                * repeated_values_string: If not null, use this value if the original value is repeated. Default: null
     *                                * td_attr: "td" attributes
     *                                * render: Template used for generation without the default process. If null, default process is used
     *                                * theme: Theme used. Default: theme of the bundle configuration
     *                                * block: Twig block used. Default: td
     */
    public function td(Environment $environment, string $columnId, Crud $crud, mixed $value, array $options = []): string
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'escape' => true,
            'repeated_values_string' => null,
            'td_attr' => [],
            'render' => null,
            'theme' => $this->theme,
            'block' => 'td',
        ]);
        $this->setRenderAllowedTypes($resolver);
        $resolver->setAllowedTypes('escape', 'bool');
        $resolver->setAllowedTypes('repeated_values_string', ['null', 'string']);
        $resolver->setAllowedTypes('td_attr', 'array');
        /** @var CrudTdResolvedOptions $options */
        $options = $resolver->resolve($this->buildOptions('crud_td', $options, $crud));

        // If the column is not to be shown, returns empty
        $sessionValues = $crud->getSessionValues();
        if (!\in_array($columnId, $sessionValues->getDisplayedColumns())) {
            return '';
        }
        $column = $crud->getColumn($columnId);

        if ($options['render']) {
            return $environment->render($options['render'], [
                'column' => $column,
                'crud' => $crud,
                'value' => $value,
                'options' => $options,
            ]);
        }

        $repeatedValue = false;
        // String used for the comparison and the "title" attribute. The original value is displayed (e.g. Twig Markup: not escaped)
        $stringValue = null;
        if (null !== $options['repeated_values_string']) {
            $stringValue = trim((string) $value); // @phpstan-ignore cast.string (Transform to string is important. Eg: Twig Markup)
            if (isset($this->lastTdValues[$crud->getSessionName()][$columnId]) && $this->lastTdValues[$crud->getSessionName()][$columnId] === $stringValue) {
                if ('' !== $stringValue) {
                    $repeatedValue = true;
                }
            } else {
                $this->lastTdValues[$crud->getSessionName()][$columnId] = $stringValue;
            }
        }

        return $this->renderBlock($environment, $options['theme'], $options['block'], array_merge($options, [
            'column' => $column,
            'crud' => $crud,
            'value' => $value,
            'repeated_value' => $repeatedValue,
            'title_value' => $stringValue,
            'options' => $options,
        ]));
    }

    /**
     * Returns CRUD display settings button.
     *
     * @param CrudDisplaySettingsOptions $options Options:
     *                                            * modal: Use modal or not. Default: true
     *                                            * render: Template used for generation without the default process. If null, default process is used
     *                                            * theme: Theme used. Default: theme of the bundle configuration
     *                                            * block: Twig block used. Default: display_settings
     */
    public function displaySettings(Environment $environment, Crud $crud, array $options = []): string
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'modal' => true,
            'render' => null,
            'theme' => $this->theme,
            'block' => 'display_settings',
        ]);
        $this->setRenderAllowedTypes($resolver);
        $resolver->setAllowedTypes('modal', 'bool');
        /** @var CrudDisplaySettingsResolvedOptions $options */
        $options = $resolver->resolve($this->buildOptions('crud_display_settings', $options, $crud));

        $form = $crud->getDisplaySettingsForm();
        if (!$form instanceof FormView) {
            throw new \Exception('Method "Crud::createView" must be called before using Twig function "crud_display_settings"');
        }

        if ($options['render']) {
            return $environment->render($options['render'], [
                'crud' => $crud,
                'form' => $form,
                'options' => $options,
            ]);
        }

        return $this->renderBlock($environment, $options['theme'], $options['block'], array_merge($options, [
            'crud' => $crud,
            'form' => $form,
            'options' => $options,
        ]));
    }

    /**
     * Search form start tag.
     *
     * @param CrudSearchFormStartOptions $options Options:
     *                                            * ajax_options: Ajax options. Default: []
     *                                            * form_attr: "form" attributes
     *                                            * render: Template used for generation without the default process. If null, default process is used
     *                                            * theme: Theme used. Default: theme of the bundle configuration
     *                                            * block: Twig block used. Default: search_form_start
     */
    public function searchFormStart(Environment $environment, Crud $crud, array $options = []): string
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'ajax_options' => [],
            'form_attr' => [],
            'render' => null,
            'theme' => $this->theme,
            'block' => 'search_form_start',
        ]);
        $this->setRenderAllowedTypes($resolver);
        $resolver->setAllowedTypes('ajax_options', ['array']);
        $resolver->setAllowedTypes('form_attr', ['array']);
        $resolver->addNormalizer('form_attr', function (Options $options, array $value) use ($crud): array {
            /** @var FormView $searchForm */
            $searchForm = $crud->getSearchForm();
            /** @var array{attr: array<string, mixed>, ...<string, mixed>} $vars */
            $vars = $searchForm->vars;
            /** @var AjaxOptions $ajaxOptions */
            $ajaxOptions = $options['ajax_options'];

            $attr = array_merge(
                [
                    'data-ec-crud-toggle' => 'search-form',
                    'data-ec-crud-search-id' => $crud->getSearchDivId(),
                    'data-ec-crud-list-id' => $crud->getListDivId(),
                ],
                $vars['attr'],
                $value,
                $this->getAjaxAttributes($this->validateAjaxOptions($ajaxOptions)),
            );

            return $attr;
        });
        /** @var CrudSearchFormStartResolvedOptions $options */
        $options = $resolver->resolve($this->buildOptions('crud_search_form_start', $options, $crud));

        if ($options['render']) {
            return $environment->render($options['render'], [
                'crud' => $crud,
                'options' => $options,
            ]);
        }

        return $this->renderBlock($environment, $options['theme'], $options['block'], array_merge($options, [
            'crud' => $crud,
            'options' => $options,
        ]));
    }

    /**
     * Search form submit button.
     *
     * @param CrudSearchFormSubmitOptions $options Options:
     *                                             * button_attr: "button" attributes
     *                                             * render: Template used for generation without the default process. If null, default process is used
     *                                             * theme: Theme used. Default: theme of the bundle configuration
     *                                             * block: Twig block used. Default: search_form_submit
     */
    public function searchFormSubmit(Environment $environment, Crud $crud, array $options = []): string
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'button_attr' => [],
            'render' => null,
            'theme' => $this->theme,
            'block' => 'search_form_submit',
        ]);
        $this->setRenderAllowedTypes($resolver);
        $resolver->setAllowedTypes('button_attr', ['array']);
        /** @var CrudSearchFormSubmitResolvedOptions $options */
        $options = $resolver->resolve($this->buildOptions('crud_search_form_submit', $options, $crud));

        if ($options['render']) {
            return $environment->render($options['render'], [
                'crud' => $crud,
                'options' => $options,
            ]);
        }

        return $this->renderBlock($environment, $options['theme'], $options['block'], array_merge($options, [
            'crud' => $crud,
            'options' => $options,
        ]));
    }

    /**
     * Search form reset button.
     *
     * @param CrudSearchFormResetOptions $options Options:
     *                                            * ajax_options: Ajax options. Default: []
     *                                            * button_attr: "button" attributes
     *                                            * render: Template used for generation without the default process. If null, default process is used
     *                                            * theme: Theme used. Default: theme of the bundle configuration
     *                                            * block: Twig block used. Default: search_form_reset
     */
    public function searchFormReset(Environment $environment, Crud $crud, array $options = []): string
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'ajax_options' => [],
            'button_attr' => [],
            'render' => null,
            'theme' => $this->theme,
            'block' => 'search_form_reset',
        ]);
        $this->setRenderAllowedTypes($resolver);
        $resolver->setAllowedTypes('ajax_options', ['array']);
        $resolver->setAllowedTypes('button_attr', ['array']);
        $resolver->addNormalizer('button_attr', function (Options $options, array $value) use ($crud): array {
            /** @var AjaxOptions $ajaxOptions */
            $ajaxOptions = $options['ajax_options'];

            return array_merge(
                [
                    'data-ec-crud-toggle' => 'search-reset',
                    'data-ec-crud-search-id' => $crud->getSearchDivId(),
                    'data-ec-crud-list-id' => $crud->getListDivId(),
                    'data-ec-crud-ajax-url' => $crud->getSearchUrl(['reset' => 1]),
                ],
                $value,
                $this->getAjaxAttributes($this->validateAjaxOptions($ajaxOptions)),
            );
        });
        /** @var CrudSearchFormResetResolvedOptions $options */
        $options = $resolver->resolve($this->buildOptions('crud_search_form_reset', $options, $crud));

        if ($options['render']) {
            return $environment->render($options['render'], [
                'crud' => $crud,
                'options' => $options,
            ]);
        }

        return $this->renderBlock($environment, $options['theme'], $options['block'], array_merge($options, [
            'crud' => $crud,
            'options' => $options,
        ]));
    }

    /**
     * Ajax form start tag.
     *
     * @param array{ajax_options?: AjaxOptions|null, attr?: array<string, mixed>, ...<string, mixed>} $options Options:
     *                                                                                                         * ajax_options: See "ajaxAttributes" method options
     *                                                                                                         * + form_start function options
     */
    public function formStartAjax(FormView $formView, array $options = []): string
    {
        $options['attr']['data-ec-crud-toggle'] = 'ajax-form';

        if (isset($options['ajax_options'])) {
            $this->validateAjaxOptions($options['ajax_options']);
            $options['attr'] = array_merge(
                $options['attr'],
                $this->getAjaxAttributes($options['ajax_options'])
            );
            unset($options['ajax_options']);
        }

        return $this->formRenderer->renderBlock($formView, 'form_start', $options);
    }

    /**
     * Displays Ajax attributes.
     *
     * @param AjaxOptions $ajaxOptions Options:
     *                                 * url: Ajax url
     *                                 * update: Update the DOM with the response - CSS selector (eg: #mydiv)
     *                                 * update_mode: Update the DOM with the response - mode (update / before / after / prepend / append). Default: update
     *                                 * on_before_send: Callback
     *                                 * on_success: Callback
     *                                 * on_error: Callback
     *                                 * on_complete: Callback
     *                                 * method: Request method. Default: POST
     *                                 * query: Query string parameters (GET)
     *                                 * body: Request body
     *                                 * cache: Use cache. Default: false
     *                                 * options: Options of the JavaScript "fetch" function
     */
    public function ajaxAttributes(Environment $environment, array $ajaxOptions): string
    {
        $this->validateAjaxOptions($ajaxOptions);
        $attributes = $this->getAjaxAttributes($ajaxOptions);
        if (0 === \count($attributes)) {
            return '';
        }

        return $this->renderBlock($environment, $this->theme, 'attributes', [
            'attr' => $attributes,
        ]);
    }

    /**
     * @param AjaxOptions $options
     *
     * @return AjaxResolvedOptions
     */
    private function validateAjaxOptions(array $options): array
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'url' => null,
            'update' => null,
            'update_mode' => null,
            'on_before_send' => null,
            'on_success' => null,
            'on_error' => null,
            'on_complete' => null,
            'method' => null,
            'query' => null,
            'body' => null,
            'cache' => null,
            'options' => null,
        ]);

        $resolver->setAllowedTypes('url', ['null', 'string']);
        $resolver->setAllowedTypes('update', ['null', 'string']);
        $resolver->setAllowedTypes('update_mode', ['null', 'string']);
        $resolver->setAllowedTypes('on_before_send', ['null', 'string', 'array']);
        $resolver->setAllowedTypes('on_success', ['null', 'string', 'array']);
        $resolver->setAllowedTypes('on_error', ['null', 'string', 'array']);
        $resolver->setAllowedTypes('on_complete', ['null', 'string', 'array']);
        $resolver->setAllowedTypes('method', ['null', 'string']);
        $resolver->setAllowedTypes('query', ['null', 'string', 'array']);
        $resolver->setAllowedTypes('body', ['null', 'string', 'array']);
        $resolver->setAllowedTypes('cache', ['null', 'bool']);
        $resolver->setAllowedTypes('options', ['null', 'array']);
        $resolver->setAllowedValues('update_mode', [null, 'update', 'before', 'after', 'prepend', 'append']);

        /** @var AjaxResolvedOptions $resolvedOptions */
        $resolvedOptions = $resolver->resolve($options);

        return $resolvedOptions;
    }

    /**
     * @param AjaxOptions $options
     *
     * @return array<string, string>
     */
    private function getAjaxAttributes(array $options): array
    {
        $attributes = [];
        foreach ($options as $optionName => $optionValue) {
            if (null === $optionValue) {
                continue;
            }

            if (\is_bool($optionValue)) {
                $optionValue = ($optionValue) ? 'true' : 'false';
            } elseif (\is_array($optionValue)) {
                $optionValue = json_encode($optionValue);
            }

            $optionName = str_replace('_', '-', $optionName);
            $attributes['data-ec-crud-ajax-'.$optionName] = (string) $optionValue;
        }

        return $attributes;
    }

    /**
     * Displays an icon.
     *
     * @param string      $iconName  Name of the icon (Twig block of the icon theme): asc, desc, display_settings, search or reset
     * @param string|null $iconTheme Icon theme used. If null, the icon theme of the bundle configuration is used
     */
    public function crudIcon(Environment $environment, string $iconName, ?string $iconTheme = null): string
    {
        if (null === $iconTheme) {
            $iconTheme = $this->iconTheme;
        }

        return $this->renderBlock($environment, $iconTheme, $iconName);
    }

    /**
     * Types of the "render", "theme" and "block" options.
     */
    private function setRenderAllowedTypes(OptionsResolver $resolver): void
    {
        $resolver->setAllowedTypes('render', ['null', 'string']);
        $resolver->setAllowedTypes('theme', 'string');
        $resolver->setAllowedTypes('block', 'string');
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function renderBlock(Environment $environment, string $templateName, string $blockName, array $parameters = []): string
    {
        $template = $environment->load($templateName);

        ob_start();
        $template->displayBlock($blockName, array_merge(['template_name' => $templateName], $parameters));

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $inlineOptions
     *
     * @return array<string, mixed>
     */
    private function buildOptions(string $function, array $inlineOptions, ?Crud $crud = null): array
    {
        $options = [];

        if (isset($this->configuration[$function])) {
            $options = $this->configuration[$function];
        }

        if (null !== $crud) {
            $options = array_merge($options, $crud->getTwigFunctionConfiguration($function));
        }

        return array_merge($options, $inlineOptions);
    }
}
