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

namespace Ecommit\CrudBundle\Form\Searcher;

use Ecommit\CrudBundle\Crud\QueryBuilderInterface;
use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * PHPStan types of the options:
 * - Input options (TOptions): closed lists, to refuse unknown options. Merged with "|".
 * - Resolved options (TResolvedOptions): open lists ("...<string, mixed>"), because they also contain the common options.
 *   Merged with "&". Do not add a bound to this template: PHPStan would lose the options of the child class.
 *
 * @phpstan-type CommonSearcherOptions array{
 *     autovalidate?: bool,
 *     validation_groups?: mixed,
 *     form_options?: array<string, mixed>,
 * }
 * @phpstan-type CommonSearcherResolvedOptions array{
 *     autovalidate: bool,
 *     validation_groups: mixed,
 *     form_options: array<string, mixed>,
 *     ...<string, mixed>
 * }
 *
 * @template TQueryBuilder of \Doctrine\ORM\QueryBuilder|\Doctrine\DBAL\Query\QueryBuilder|QueryBuilderInterface
 * @template TOptions of array<string, mixed> = array{} Options of the searcher, without the common options
 * @template TResolvedOptions = array<string, mixed> Resolved options of the searcher, without the common options
 */
interface SearcherInterface
{
    /**
     * @param CommonSearcherResolvedOptions&TResolvedOptions $options
     */
    public function buildForm(SearchFormBuilder $builder, array $options): void;

    /**
     * @param TQueryBuilder                                  $queryBuilder
     * @param CommonSearcherResolvedOptions&TResolvedOptions $options
     */
    public function updateQueryBuilder(mixed $queryBuilder, array $options): void;

    public function configureOptions(OptionsResolver $resolver): void;
}
