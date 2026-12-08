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
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Contracts\Translation\TranslatableInterface;

final class SearchFormBuilder
{
    private array $options;
    private FormBuilderInterface|FormInterface|FormView $form;
    private array $filters = [];

    public function __construct(private ContainerInterface $container, private Crud $crud, private SearcherInterface $defaultData, ?string $type, array $options)
    {
        $resolver = new OptionsResolver();
        $resolver->setDefaults([
            'autovalidate' => true,
            'validation_groups' => null,
            'form_options' => [],
        ]);
        $defaultData->configureOptions($resolver);
        $this->options = $resolver->resolve($options);

        $this->createFormBuilder($type);
    }

    private function createFormBuilder(?string $type): void
    {
        $formFactory = $this->container->get('form.factory');

        $formOptions = $this->options['form_options'];
        if (!isset($formOptions['validation_groups']) && null !== $this->options['validation_groups']) {
            $formOptions['validation_groups'] = $this->options['validation_groups'];
        }

        if (null !== $type) {
            $this->form = $formFactory->createBuilder($type, null, $formOptions);
        } else {
            $formName = \sprintf('crud_search_%s', $this->crud->getSessionName());
            $this->form = $formFactory->createNamedBuilder($formName, SearchFormType::class, null, $formOptions);
        }
    }

    public function addFilter(string $property, string $filter, array $options = []): self
    {
        if (!$this->form instanceof FormBuilderInterface) {
            throw new \Exception('The "addFilter" method cannot be called after the form creation');
        }
        if (!$this->container->get('ecommit_crud.filters')->has($filter)) {
            throw new \Exception(\sprintf('The filter "%s" does not exist', $filter));
        }
        /** @var FilterInterface $filterService */
        $filterService = $this->container->get('ecommit_crud.filters')->get($filter);

        // Groups defined in "form_options" or in the form type: used only if they are a name or a list (a function expects the
        // search form, not the field)
        $formGroups = $this->form->getOption('validation_groups');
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
                $columns = $this->crud->getColumns();
                if (\array_key_exists($options['column_id'], $columns)) {
                    return $columns[$options['column_id']]->getSearchAlias();
                }

                $virtualColumns = $this->crud->getVirtualColumns();
                if (\array_key_exists($options['column_id'], $virtualColumns)) {
                    return $virtualColumns[$options['column_id']]->getSearchAlias();
                }

                return null;
            },
            'label' => function (Options $options): string|TranslatableInterface|null {
                $columns = $this->crud->getColumns();
                if (\array_key_exists($options['column_id'], $columns)) {
                    return $columns[$options['column_id']]->getLabel();
                }

                return null;
            },
        ]);
        $resolver->setAllowedTypes('update_query_builder', ['null', 'callable']);
        $filterService->configureOptions($resolver);
        $resolvedOptions = $resolver->resolve($options);

        $this->filters[$property] = [
            'name' => $filter,
            'options' => $resolvedOptions,
        ];

        return $this;
    }

    public function addField(string $property, string $type, array $options = []): self
    {
        $this->getFormBuilder()->add($property, $type, $options);

        return $this;
    }

    public function getField(string $property): FormBuilderInterface|FormInterface|FormView
    {
        if ($this->form instanceof FormView) {
            return $this->form[$property];
        }

        return $this->form->get($property);
    }

    public function createForm(): self
    {
        $this->defaultData->buildForm($this, $this->options);

        // Add filters
        foreach ($this->filters as $property => $filter) {
            // Check if column exists
            $columnId = $filter['options']['column_id'];
            if (!\array_key_exists($columnId, $this->crud->getColumns()) && !\array_key_exists($columnId, $this->crud->getVirtualColumns())) {
                throw new \Exception(\sprintf('The column "%s" does not exist', $columnId));
            }

            /** @var FilterInterface $filterService */
            $filterService = $this->container->get('ecommit_crud.filters')->get($filter['name']);
            $filterService->buildForm($this, $property, $filter['options']);
        }

        $this->getFormBuilder()->setAction($this->crud->getSearchUrl());
        $this->form = $this->getFormBuilder()->getForm();

        return $this;
    }

    public function createFormView(): self
    {
        $this->form = $this->getForm()->createView();

        return $this;
    }

    public function getFormBuilder(): FormBuilderInterface
    {
        if (!$this->form instanceof FormBuilderInterface) {
            throw new \Exception('The object "FormBuilderInterface" no longer exists since the call of the method "SearchFormBuilder::createForm".');
        }

        return $this->form;
    }

    public function getForm(): FormInterface
    {
        if ($this->form instanceof FormBuilderInterface) {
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

    public function getDefaultData(): SearcherInterface
    {
        return $this->defaultData;
    }

    public function setData(?SearcherInterface $data): self
    {
        if ($this->form instanceof FormView) {
            throw new \Exception('The method "SearchFormBuilder::setData" cannot be called after "SearchFormBuilder::createFormView".');
        }

        $this->form->setData($data);

        return $this;
    }

    public function updateQueryBuilder(\Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface $queryBuilder, SearcherInterface $searcher): self
    {
        $searcher->updateQueryBuilder($queryBuilder, $this->options);

        foreach ($this->filters as $property => $filter) {
            $propertyAccessor = PropertyAccess::createPropertyAccessor();
            $value = $propertyAccessor->getValue($searcher, $property);

            if ($filter['options']['update_query_builder']) {
                $filter['options']['update_query_builder']($queryBuilder, $property, $value, $filter['options']);
            } else {
                /** @var FilterInterface $filterService */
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
