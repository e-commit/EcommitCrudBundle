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

namespace Ecommit\CrudBundle\Crud;

use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Twig\Environment;

/**
 * @phpstan-type CrudResponseGeneratorOptions array{
 *     template_generator: callable('index'|'list'|'search'): string,
 *     before_build?: (callable(Crud, array<string, mixed>): array<string, mixed>)|null,
 *     after_build?: (callable(Crud, array<string, mixed>): array<string, mixed>)|null,
 * }
 * @phpstan-type CrudResponseGeneratorResolvedOptions array{
 *     template_generator: callable('index'|'list'|'search'): string,
 *     before_build: (callable(Crud, array<string, mixed>): array<string, mixed>)|null,
 *     after_build: (callable(Crud, array<string, mixed>): array<string, mixed>)|null,
 * }
 */
final class CrudResponseGenerator implements ServiceSubscriberInterface
{
    /**
     * @param ServiceLocator<mixed> $container
     */
    public function __construct(private ContainerInterface $container)
    {
    }

    /**
     * @param CrudResponseGeneratorOptions $options
     */
    public function getResponse(Crud $crud, array $options): Response
    {
        $options = $this->getOptions($options);
        $data = $this->processCrud($crud, $options);

        return $this->renderCrud($this->getTemplateName($options['template_generator'], 'index'), $data);
    }

    /**
     * @param CrudResponseGeneratorOptions $options
     */
    public function getAjaxResponse(Crud $crud, array $options): Response
    {
        $options = $this->getOptions($options);
        $data = $this->processCrud($crud, $options);

        $request = $this->getRequest();
        if ($request->query->has('search')) {
            return new JsonResponse([
                'render_search' => $this->renderCrudView($this->getTemplateName($options['template_generator'], 'search'), $data),
                'render_list' => $this->renderCrudView($this->getTemplateName($options['template_generator'], 'list'), $data),
            ]);
        } elseif ($request->query->has('display-settings')) {
            /** @var FormView $displaySettingsForm */
            $displaySettingsForm = $crud->getDisplaySettingsForm();
            /** @var array{valid: bool, ...<string, mixed>} $vars */
            $vars = $displaySettingsForm->vars;

            return new JsonResponse([
                'render_list' => $this->renderCrudView($this->getTemplateName($options['template_generator'], 'list'), $data),
                'form_is_valid' => $vars['valid'],
            ]);
        }

        return $this->renderCrud($this->getTemplateName($options['template_generator'], 'list'), $data);
    }

    /**
     * @param CrudResponseGeneratorOptions $options
     *
     * @return array<string, mixed>
     */
    public function getCrudData(Crud $crud, array $options): array
    {
        $options = $this->getOptions($options);

        return $this->processCrud($crud, $options);
    }

    /**
     * @param CrudResponseGeneratorOptions $options
     *
     * @return array{render_search: string, render_list: string}
     */
    public function getCrudContents(Crud $crud, array $options): array
    {
        $data = $this->getCrudData($crud, $options);

        return [
            'render_search' => $this->renderCrudView($this->getTemplateName($options['template_generator'], 'search'), $data),
            'render_list' => $this->renderCrudView($this->getTemplateName($options['template_generator'], 'list'), $data),
        ];
    }

    /**
     * @param CrudResponseGeneratorResolvedOptions $options
     *
     * @return array<string, mixed>
     */
    private function processCrud(Crud $crud, array $options): array
    {
        $data = [
            'crud' => $crud,
        ];

        $request = $this->getRequest();

        if ($request->query->has('search')) {
            $crud->processSearchForm();
        }

        if (null !== $options['before_build']) {
            $data = $options['before_build']($crud, $data);
        }

        $crud->build();

        if (null !== $options['after_build']) {
            $data = $options['after_build']($crud, $data);
        }

        $crud->createView();

        return $data;
    }

    /**
     * @param CrudResponseGeneratorOptions $options
     *
     * @return CrudResponseGeneratorResolvedOptions
     */
    private function getOptions(array $options): array
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'before_build' => null,
            'after_build' => null,
        ]);
        $resolver->setRequired([
            'template_generator',
        ]);
        $resolver->setAllowedTypes('template_generator', 'callable');
        $resolver->setAllowedTypes('before_build', ['null', 'callable']);
        $resolver->setAllowedTypes('after_build', ['null', 'callable']);

        /** @var CrudResponseGeneratorResolvedOptions $resolvedOptions */
        $resolvedOptions = $resolver->resolve($options);

        return $resolvedOptions;
    }

    /**
     * @param callable('index'|'list'|'search'): string $templateGenerator
     * @param 'index'|'list'|'search'                   $action
     */
    private function getTemplateName(callable $templateGenerator, string $action): string
    {
        return $templateGenerator($action);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function renderCrudView(string $view, array $parameters = []): string
    {
        return $this->container->get('twig')->render($view, $parameters);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function renderCrud(string $view, array $parameters = [], ?Response $response = null): Response
    {
        $content = $this->container->get('twig')->render($view, $parameters);

        if (null === $response) {
            $response = new Response();
        }

        $response->setContent($content);

        return $response;
    }

    private function getRequest(): Request
    {
        return $this->container->get('request_stack')->getCurrentRequest() ?? throw new \Exception('CrudResponseGenerator: No current request.');
    }

    public static function getSubscribedServices(): array
    {
        return [
            'twig' => Environment::class,
            'request_stack' => RequestStack::class,
        ];
    }
}
