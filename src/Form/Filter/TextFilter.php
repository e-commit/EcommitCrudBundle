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
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @phpstan-type TextFilterOptions array{
 *     starts_with?: bool,
 *     ends_with?: bool,
 *     min_length?: int<0, max>|null,
 *     max_length?: int<1, max>|null,
 *     type?: class-string<FormTypeInterface<*>>,
 * }
 * @phpstan-type TextFilterResolvedOptions array{
 *     starts_with: bool,
 *     ends_with: bool,
 *     min_length: int<0, max>|null,
 *     max_length: int<1, max>|null,
 *     type: class-string<FormTypeInterface<*>>,
 *     ...<string, mixed>
 * }
 *
 * @template TOptions of array<string, mixed> = array{}
 * @template TResolvedOptions = array<string, mixed>
 *
 * @extends AbstractFilter<
 *     \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder,
 *     TextFilterOptions|TOptions,
 *     TextFilterResolvedOptions&TResolvedOptions
 * >
 */
class TextFilter extends AbstractFilter
{
    protected const LIKE_ESCAPE_CHAR = '!';

    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void
    {
        $constraints = [];
        if (null !== $options['min_length'] || null !== $options['max_length']) {
            $constraints[] = new Assert\Length(
                min: $options['min_length'],
                max: $options['max_length'],
            );
        }
        $typeOptions = $this->getTypeOptions($options, ['constraints' => $constraints]);
        $builder->addField($property, $options['type'], $typeOptions);
    }

    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void
    {
        if (null === $value || '' === $value || !\is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return;
        }
        // Useful if "autovalidate" option is disabled
        if (isset($options['max_length']) && mb_strlen($value, 'UTF-8') > $options['max_length']) {
            return;
        }

        $parameterName = $this->getParameterName('value_text_', $property);

        if ($options['starts_with'] && $options['ends_with']) {
            $queryBuilder->andWhere(\sprintf('%s = :%s', $options['search_alias'], $parameterName))
                ->setParameter($parameterName, $value);
        } else {
            $after = (true === $options['starts_with']) ? '' : '%';
            $before = (true === $options['ends_with']) ? '' : '%';
            $like = $after.$this->escapeLike($queryBuilder, $value).$before;
            $queryBuilder->andWhere(\sprintf("%s LIKE :%s ESCAPE '%s'", $options['search_alias'], $parameterName, self::LIKE_ESCAPE_CHAR))
                ->setParameter($parameterName, $like);
        }
    }

    public function supportsQueryBuilder(object $queryBuilder): bool
    {
        return $queryBuilder instanceof \Doctrine\ORM\QueryBuilder || $queryBuilder instanceof \Doctrine\DBAL\Query\QueryBuilder;
    }

    protected function escapeLike(mixed $queryBuilder, string $value): string
    {
        if ($queryBuilder instanceof \Doctrine\ORM\QueryBuilder) {
            return $queryBuilder->getEntityManager()->getConnection()->getDatabasePlatform()->escapeStringForLike($value, self::LIKE_ESCAPE_CHAR);
        }

        // The DBAL QueryBuilder does not expose its connection: platform-specific wildcards (e.g. "[" on SQL Server) cannot be escaped
        return strtr($value, [
            self::LIKE_ESCAPE_CHAR => self::LIKE_ESCAPE_CHAR.self::LIKE_ESCAPE_CHAR,
            '%' => self::LIKE_ESCAPE_CHAR.'%',
            '_' => self::LIKE_ESCAPE_CHAR.'_',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'starts_with' => false,
            'ends_with' => false,
            'min_length' => null,
            'max_length' => 255,
            'type' => TextType::class,
        ]);
        $resolver->setAllowedTypes('starts_with', 'bool');
        $resolver->setAllowedTypes('ends_with', 'bool');
        $resolver->setAllowedTypes('min_length', ['null', 'int']);
        $resolver->setAllowedValues('min_length', static fn (?int $value): bool => null === $value || $value >= 0);
        $resolver->setAllowedTypes('max_length', ['null', 'int']);
        $resolver->setAllowedValues('max_length', static fn (?int $value): bool => null === $value || $value >= 1);
        $resolver->setAllowedTypes('type', 'string');
        $resolver->setAllowedValues('type', static fn (string $value): bool => is_a($value, FormTypeInterface::class, true));
    }
}
