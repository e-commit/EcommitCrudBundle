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

use Ecommit\CrudBundle\Form\Filter\FilterInterface;
use Ecommit\CrudBundle\Form\Searcher\SearcherInterface;
use Ecommit\CrudBundle\Form\Type\SearchFormType;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @phpstan-import-type CommonFilterOptions from FilterInterface
 * @phpstan-import-type CommonFilterResolvedOptions from FilterInterface
 * @phpstan-import-type CommonSearcherResolvedOptions from SearcherInterface
 */
final class SearchFormBuilder
{
    /**
     * @var CommonSearcherResolvedOptions
     */
    private array $options;

    /**
     * Kept after the creation of the form: used to create a new form (see setData).
     *
     * @var FormBuilderInterface<SearcherInterface<*, *, *>|null>
     */
    private FormBuilderInterface $formBuilder;

    /**
     * Null before the call of the method "createForm".
     *
     * @var FormInterface<SearcherInterface<*, *, *>|null>|FormView|null
     */
    private FormInterface|FormView|null $form = null;

    /**
     * @var array<string, array{name: string, options: CommonFilterResolvedOptions}>
     */
    private array $filters = [];

    /**
     * @param ServiceLocator<mixed> $container
     * @param SearcherInterface<*, *, *> $defaultData
     * @param class-string<FormTypeInterface<*>>|null $type
     * @param array<string, mixed> $options
     *
     * @internal Created by Crud
     */
    public function __construct(private ContainerInterface $container, private Crud $crud, private SearcherInterface $defaultData, ?string $type, array $options)
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'autovalidate' => true,
            'validation_groups' => null,
            'form_options' => [],
        ]);
        $resolver->setAllowedTypes('autovalidate', 'bool');
        $resolver->setAllowedTypes('form_options', 'array');
        $defaultData->configureOptions($resolver);
        /** @var CommonSearcherResolvedOptions $resolvedOptions */
        $resolvedOptions = $resolver->resolve($options);
        $this->options = $resolvedOptions;

        $this->createFormBuilder($type);
    }

    /**
     * @param class-string<FormTypeInterface<*>>|null $type
     */
    private function createFormBuilder(?string $type): void
    {
        $formFactory = $this->container->get('form.factory');

        $formOptions = $this->options['form_options'];
        if (!isset($formOptions['validation_groups']) && null !== $this->options['validation_groups']) {
            $formOptions['validation_groups'] = $this->options['validation_groups'];
        }

        if (null !== $type) {
            $this->formBuilder = $formFactory->createBuilder($type, null, $formOptions); // @phpstan-ignore argument.type (The data type of this form is unknown here)
        } else {
            $formName = \sprintf('crud_search_%s', $this->crud->getSessionName());
            $this->formBuilder = $formFactory->createNamedBuilder($formName, SearchFormType::class, null, $formOptions);
        }
    }

    /**
     * @template TOptions of array<string, mixed>
     *
     * @param class-string<FilterInterface<*, TOptions, *>> $filter
     * @param array<K of key-of<CommonFilterOptions|TOptions>, (CommonFilterOptions|TOptions)[K]> $options
     */
    public function addFilter(string $property, string $filter, array $options = []): self
    {
        if (null !== $this->form) {
            throw new \Exception('The "addFilter" method cannot be called after the form creation');
        }
        if (!$this->container->get('ecommit_crud.filters')->has($filter)) {
            throw new \Exception(\sprintf('The filter "%s" does not exist', $filter));
        }
        $filterService = $this->container->get('ecommit_crud.filters')->get($filter);

        // Groups defined in "form_options" or in the form type: used only if they are a name or a list (a function expects the
        // search form, not the field)
        $formGroups = $this->formBuilder->getOption('validation_groups');
        if (!\is_string($formGroups) && (!\is_array($formGroups) || \is_callable($formGroups))) {
            $formGroups = null;
        }

        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'column_id' => $property,
            'autovalidate' => $this->options['autovalidate'],
            'validation_groups' => $this->options['validation_groups'] ?? $formGroups,
            'required' => false,
            'type_options' => [],
            'update_query_builder' => null,
            'search_alias' => function (Options $options): ?string {
                /** @var string $columnId */
                $columnId = $options['column_id'];
                $columns = $this->crud->getColumns();
                if (\array_key_exists($columnId, $columns)) {
                    return $columns[$columnId]->getSearchAlias();
                }

                $virtualColumns = $this->crud->getVirtualColumns();
                if (\array_key_exists($columnId, $virtualColumns)) {
                    return $virtualColumns[$columnId]->getSearchAlias();
                }

                return null;
            },
            'label' => function (Options $options): string|TranslatableInterface|null {
                /** @var string $columnId */
                $columnId = $options['column_id'];
                $columns = $this->crud->getColumns();
                if (\array_key_exists($columnId, $columns)) {
                    return $columns[$columnId]->getLabel();
                }

                return null;
            },
        ]);
        $resolver->setAllowedTypes('column_id', 'string');
        $resolver->setAllowedTypes('autovalidate', 'bool');
        $resolver->setAllowedTypes('required', 'bool');
        $resolver->setAllowedTypes('type_options', 'array');
        $resolver->setAllowedTypes('update_query_builder', ['null', 'callable']);
        $resolver->setAllowedTypes('search_alias', ['null', 'string']);
        $resolver->setAllowedTypes('label', ['null', 'bool', 'string', TranslatableInterface::class]);
        $filterService->configureOptions($resolver);
        /** @var CommonFilterResolvedOptions $resolvedOptions */
        $resolvedOptions = $resolver->resolve($options);

        $this->filters[$property] = [
            'name' => $filter,
            'options' => $resolvedOptions,
        ];

        return $this;
    }

    /**
     * @param class-string<FormTypeInterface<*>> $type
     * @param array<string, mixed> $options
     */
    public function addField(string $property, string $type, array $options = []): self
    {
        $this->getFormBuilder()->add($property, $type, $options);

        return $this;
    }

    /**
     * Builder of a field (in "buildForm"). After the creation of the form: use getForm()->get() or getFormView()[].
     *
     * @return FormBuilderInterface<mixed>
     */
    public function getField(string $property): FormBuilderInterface
    {
        if (null !== $this->form) {
            throw new \Exception('The method "SearchFormBuilder::getField" cannot be used after the call of the method "SearchFormBuilder::createForm": use "getForm()->get()" or "getFormView()[]".');
        }

        return $this->formBuilder->get($property);
    }

    /**
     * @internal Called by Crud
     */
    public function createForm(): self
    {
        $this->defaultData->buildForm($this, $this->options); // @phpstan-ignore argument.type (The options of the searcher are unknown here)

        // Add filters
        foreach ($this->filters as $property => $filter) {
            // Check if column exists
            $columnId = $filter['options']['column_id'];
            if (!\array_key_exists($columnId, $this->crud->getColumns()) && !\array_key_exists($columnId, $this->crud->getVirtualColumns())) {
                throw new \Exception(\sprintf('The column "%s" does not exist', $columnId));
            }

            $filterService = $this->container->get('ecommit_crud.filters')->get($filter['name']);
            $filterService->buildForm($this, $property, $filter['options']);
        }

        $this->getFormBuilder()->setAction($this->crud->getSearchUrl());
        $this->form = $this->formBuilder->getForm();

        return $this;
    }

    /**
     * @internal Called by Crud
     */
    public function createFormView(): self
    {
        $this->form = $this->getForm()->createView();

        return $this;
    }

    /**
     * @return FormBuilderInterface<SearcherInterface<*, *, *>|null>
     */
    public function getFormBuilder(): FormBuilderInterface
    {
        if (null !== $this->form) {
            throw new \Exception('The object "FormBuilderInterface" cannot be used after the call of the method "SearchFormBuilder::createForm".');
        }

        return $this->formBuilder;
    }

    /**
     * @return FormInterface<SearcherInterface<*, *, *>|null>
     */
    public function getForm(): FormInterface
    {
        if (null === $this->form) {
            throw new \Exception('The object "FormInterface" exists only after the call of the method "SearchFormBuilder::createForm".');
        } elseif (!$this->form instanceof FormInterface) {
            throw new \Exception('The object "FormInterface" no longer exists since the call of the method "SearchFormBuilder::createFormView"');
        }

        return $this->form;
    }

    public function getFormView(): FormView
    {
        if (!$this->form instanceof FormView) {
            throw new \Exception('The object "FormView" exists only after the call of the method "SearchFormBuilder::createFormView".');
        }

        return $this->form;
    }

    /**
     * @return SearcherInterface<*, *, *>
     */
    public function getDefaultData(): SearcherInterface
    {
        return $this->defaultData;
    }

    /**
     * @internal Called by Crud
     *
     * @param SearcherInterface<*, *, *>|null $data
     */
    public function setData(?SearcherInterface $data): self
    {
        if ($this->form instanceof FormView) {
            throw new \Exception('The method "SearchFormBuilder::setData" cannot be called after "SearchFormBuilder::createFormView".');
        }
        if ($this->form?->isSubmitted()) {
            // The data of a submitted form cannot be changed (e.g. Crud::reset after a search): new form, not submitted
            $this->form = $this->formBuilder->getForm();
        }

        ($this->form ?? $this->formBuilder)->setData($data);

        return $this;
    }

    /**
     * @internal Called by Crud
     *
     * @param SearcherInterface<*, *, *> $searcher
     */
    public function updateQueryBuilder(\Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface $queryBuilder, SearcherInterface $searcher): self
    {
        $searcher->updateQueryBuilder($queryBuilder, $this->options); // @phpstan-ignore argument.type, argument.type (The types of the searcher are unknown here)

        foreach ($this->filters as $property => $filter) {
            $propertyAccessor = PropertyAccess::createPropertyAccessor();
            $value = $propertyAccessor->getValue($searcher, $property);

            if ($filter['options']['update_query_builder']) {
                $filter['options']['update_query_builder']($queryBuilder, $property, $value, $filter['options']);
            } else {
                $filterService = $this->container->get('ecommit_crud.filters')->get($filter['name']);
                if (!$filterService->supportsQueryBuilder($queryBuilder)) {
                    throw new \Exception(\sprintf('The filter "%s" does not support "%s" query builder', $filter['name'], $queryBuilder::class));
                }
                $filterService->updateQueryBuilder($queryBuilder, $property, $value, $filter['options']);
            }
        }

        return $this;
    }
}
