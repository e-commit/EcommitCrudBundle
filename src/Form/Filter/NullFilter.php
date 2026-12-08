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

namespace Ecommit\CrudBundle\Form\Filter;

use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class NullFilter extends AbstractFilter
{
    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void
    {
        if (true === ($options['yes_no'] ?? false)) {
            $typeOptions = $this->getTypeOptions($options, [
                'choices' => [
                    'filter.true' => BooleanFilter::VALUE_TRUE,
                    'filter.false' => BooleanFilter::VALUE_FALSE,
                ],
                'choice_translation_domain' => 'EcommitCrudBundle',
            ]);
            $builder->addField($property, ChoiceType::class, $typeOptions);

            return;
        }

        $builder->addField($property, CheckboxType::class, $this->getTypeOptions($options));
    }

    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        $this->addCondition($queryBuilder, $value, $options, 'IS NULL', 'IS NOT NULL');
    }

    protected function addCondition(mixed $queryBuilder, mixed $value, array $options, string $yesCondition, string $noCondition): void
    {
        if (true === ($options['yes_no'] ?? false)) {
            $condition = match ($value) {
                BooleanFilter::VALUE_TRUE => $yesCondition,
                BooleanFilter::VALUE_FALSE => $noCondition,
                default => null,
            };
        } else {
            $condition = $value ? $yesCondition : null;
        }

        if (null !== $condition) {
            $queryBuilder->andWhere(\sprintf('%s %s', $options['alias_search'], $condition));
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'yes_no' => false,
        ]);
        $resolver->setAllowedTypes('yes_no', 'bool');
    }
}
