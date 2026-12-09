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

use Ecommit\CrudBundle\Crud\Http\QueryBuilder as HttpQueryBuilder;
use Ecommit\CrudBundle\Crud\QueryBuilderInterface;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * PHPStan types of the options:
 * - Input options (TOptions): closed lists, to refuse unknown options. Merged with "|".
 * - Resolved options (TResolvedOptions): open lists ("...<string, mixed>"), because they also contain the common options.
 *   Merged with "&". Do not add a bound to this template: PHPStan would lose the options of the child class.
 *
 * @phpstan-type CommonFilterOptions array{
 *     column_id?: string,
 *     autovalidate?: bool,
 *     validation_groups?: mixed,
 *     required?: bool,
 *     type_options?: array<string, mixed>,
 *     update_query_builder?: (
 *         (callable(\Doctrine\ORM\QueryBuilder, string, mixed, CommonFilterResolvedOptions): mixed)
 *         |(callable(\Doctrine\DBAL\Query\QueryBuilder, string, mixed, CommonFilterResolvedOptions): mixed)
 *         |(callable(HttpQueryBuilder, string, mixed, CommonFilterResolvedOptions): mixed)
 *         |(callable(QueryBuilderInterface, string, mixed, CommonFilterResolvedOptions): mixed)
 *     )|null,
 *     search_alias?: string,
 *     label?: string|TranslatableInterface|false|null,
 * }
 * @phpstan-type CommonFilterResolvedOptions array{
 *     column_id: string,
 *     autovalidate: bool,
 *     validation_groups: mixed,
 *     required: bool,
 *     type_options: array<string, mixed>,
 *     update_query_builder: (callable(\Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface, string, mixed, array<string, mixed>): mixed)|null,
 *     search_alias: string,
 *     label: string|TranslatableInterface|false|null,
 *     ...<string, mixed>
 * }
 *
 * @template TQueryBuilder of \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface
 * @template TOptions of array<string, mixed> = array{} Options of the filter, without the common options
 * @template TResolvedOptions = array<string, mixed> Resolved options of the filter, without the common options
 */
interface FilterInterface
{
    /**
     * @param CommonFilterResolvedOptions&TResolvedOptions $options
     */
    public function buildForm(SearchFormBuilder $builder, string $property, array $options): void;

    /**
     * @param TQueryBuilder                                $queryBuilder
     * @param CommonFilterResolvedOptions&TResolvedOptions $options
     */
    public function updateQueryBuilder(mixed $queryBuilder, string $property, mixed $value, array $options): void;

    public function configureOptions(OptionsResolver $resolver): void;

    /**
     * @phpstan-assert-if-true TQueryBuilder $queryBuilder
     */
    public function supportsQueryBuilder(object $queryBuilder): bool;

    public static function getName(): string;
}
