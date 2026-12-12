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

namespace Ecommit\CrudBundle\Form\Type;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use Ecommit\CrudBundle\Form\DataTransformer\Entity\EntitiesToIdsTransformer;
use Ecommit\CrudBundle\Form\DataTransformer\Entity\EntityToIdTransformer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Exception\InvalidConfigurationException;
use Symfony\Component\Form\Exception\RuntimeException;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Routing\RouterInterface;

/**
 * @phpstan-type EntityAjaxTypeResolvedOptions array{
 *     class: class-string,
 *     route_name: string,
 *     route_parameters: array<string, mixed>,
 *     multiple: bool,
 *     em: EntityManagerInterface,
 *     query_builder: QueryBuilder,
 *     choice_label: (\Closure(object): (scalar|\Stringable|null))|string|null,
 *     max_elements: int,
 *     identifier: string,
 *     ...<string, mixed>
 * }
 *
 * @extends AbstractType<object>
 */
final class EntityAjaxType extends AbstractType
{
    public function __construct(private ManagerRegistry $registry, private RouterInterface $router)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var EntityAjaxTypeResolvedOptions $options */
        $transformer = $options['multiple']
            ? new EntitiesToIdsTransformer($options['query_builder'], $options['identifier'], true, $options['max_elements'])
            : new EntityToIdTransformer($options['query_builder'], $options['identifier'], true);

        $builder->addViewTransformer($transformer);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        /**
         * @var EntityAjaxTypeResolvedOptions                $options
         * @var array{full_name: string, ...<string, mixed>} $vars
         */
        $vars = $view->vars;
        $vars['url'] = $this->router->generate($options['route_name'], $options['route_parameters']);
        $vars['multiple'] = $options['multiple'];
        $vars['list_is_synchronized'] = $form->isSynchronized();

        if ($options['multiple']) {
            $vars['full_name'] .= '[]';
        }

        if ($form->isSynchronized()) {
            // Selected entities (id => label)
            $data = $form->getNormData();
            if ($options['multiple']) {
                /** @var iterable<object>|null $entities */
                $entities = $data;
                $vars['value'] = $this->getChoices($entities ?? [], $options);
            } elseif (\is_object($data)) {
                $vars['value'] = $this->getChoices([$data], $options);
            }
        }

        $view->vars = $vars;
    }

    /**
     * @param iterable<object>              $entities
     * @param EntityAjaxTypeResolvedOptions $options
     *
     * @return array<string> Labels, by id
     */
    private function getChoices(iterable $entities, array $options): array
    {
        $accessor = PropertyAccess::createPropertyAccessor();
        $choiceLabel = $options['choice_label'];

        $choices = [];
        foreach ($entities as $entity) {
            if ($choiceLabel instanceof \Closure) {
                $label = $choiceLabel($entity);
            } elseif (null !== $choiceLabel && '' !== $choiceLabel) {
                /** @var scalar|\Stringable|null $label */
                $label = $accessor->getValue($entity, $choiceLabel);
            } elseif (method_exists($entity, '__toString')) {
                $label = $entity;
            } else {
                throw new \Exception('"choice_label" option or "__toString" method must be defined"');
            }
            /** @var int|string|\Stringable $id */
            $id = $accessor->getValue($entity, $options['identifier']);
            $choices[(string) $id] = (string) $label;
        }

        return $choices;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired([
            'class',
            'route_name',
        ]);
        $resolver->setDefaults([
            'compound' => false,
            'multiple' => false,
            'em' => null,
            'query_builder' => null,
            'choice_label' => null,
            'route_parameters' => [],
            'max_elements' => 10000,
            'identifier' => null, // Null: primary key of the class (see the normalizer). Read back by EntityAjaxFilter
        ]);
        $resolver->setAllowedTypes('class', 'string');
        $resolver->setAllowedValues('class', static fn (string $value): bool => class_exists($value));
        $resolver->setAllowedTypes('route_name', 'string');
        $resolver->setAllowedTypes('route_parameters', 'array');
        $resolver->setAllowedTypes('multiple', 'bool');
        $resolver->setAllowedTypes('em', ['null', 'string']);
        $resolver->setAllowedTypes('query_builder', ['null', QueryBuilder::class, \Closure::class]);
        $resolver->setAllowedTypes('choice_label', ['null', 'string', \Closure::class]);
        $resolver->setAllowedTypes('max_elements', 'int');
        $resolver->setAllowedValues('max_elements', static fn (int $value): bool => $value >= 0);
        $resolver->setAllowedTypes('identifier', ['null', 'string']);

        $emNormalizer = function (Options $options, ?string $em): ObjectManager {
            if (null !== $em) {
                return $this->registry->getManager($em);
            }

            /** @var class-string $class */
            $class = $options['class'];
            $em = $this->registry->getManagerForClass($class);
            if (null === $em) {
                throw new RuntimeException(\sprintf('Class "%s" : Entity manager not found', $class));
            }

            return $em;
        };
        $resolver->setNormalizer('em', $emNormalizer);

        $queryBuilderNormalizer = static function (Options $options, QueryBuilder|\Closure|null $queryBuilder): QueryBuilder {
            /** @var EntityManagerInterface $em */
            $em = $options['em'];
            /** @var class-string $class */
            $class = $options['class'];

            if (null === $queryBuilder) {
                $queryBuilder = $em->createQueryBuilder()
                    ->from($class, 'c')
                    ->select('c');
            }

            if ($queryBuilder instanceof \Closure) {
                /** @var QueryBuilder $queryBuilder */
                $queryBuilder = $queryBuilder($em->getRepository($class));
            }

            return $queryBuilder;
        };
        $resolver->setNormalizer('query_builder', $queryBuilderNormalizer);

        $identifierNormalizer = static function (Options $options, ?string $identifier): string {
            if (null !== $identifier) {
                return $identifier;
            }

            /** @var EntityManagerInterface $em */
            $em = $options['em'];
            /** @var class-string $class */
            $class = $options['class'];
            $identifiers = $em->getClassMetadata($class)->getIdentifierFieldNames();
            if (1 !== \count($identifiers)) {
                throw new InvalidConfigurationException('Identifier not unique');
            }

            return $identifiers[0];
        };
        $resolver->setNormalizer('identifier', $identifierNormalizer);
    }

    public function getBlockPrefix(): string
    {
        return 'ecommit_crud_entity_ajax';
    }
}
