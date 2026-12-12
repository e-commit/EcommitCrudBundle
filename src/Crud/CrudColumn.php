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

use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Validation;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @phpstan-type CrudColumnOptions array{
 *     id: string,
 *     alias: string,
 *     label?: string|TranslatableInterface,
 *     sortable?: bool,
 *     displayed_by_default?: bool,
 *     sort_alias?: string|array<string>,
 *     search_alias?: string,
 * }
 * @phpstan-type CrudColumnResolvedOptions array{
 *     id: string,
 *     alias: string,
 *     label: string|TranslatableInterface,
 *     sortable: bool,
 *     displayed_by_default: bool,
 *     sort_alias: string|array<string>,
 *     search_alias: string,
 * }
 */
final class CrudColumn
{
    /**
     * @var CrudColumnResolvedOptions
     */
    private array $options;

    /**
     * Constructor.
     *
     * @param CrudColumnOptions $options Options:
     *                                   * id : Column id (used everywhere inside the crud) (Required)
     *                                   * alias: Column SQL alias (Required)
     *                                   * label: Column label (used in the header table) (Default: id option)
     *                                   * sortable: If the column is sortable (Défault: true)
     *                                   * displayed_by_default: If the column is displayed, by default (Default: true)
     *                                   * sort_alias: Column(s) SQL alias (string or array of strings), used during sorting (Defaut: alias option)
     *                                   * search_alias: Column SQL alias, used during searchs (Defaut: alias option)
     *
     * @internal Created by Crud from the options of CrudConfig::addColumn
     */
    public function __construct(array $options)
    {
        $resolver = new OptionsResolver();
        $resolver->setRequired([
            'id',
            'alias',
        ]);
        $resolver->setDefaults([
            'label' => static fn (Options $options): string => $options['id'], // @phpstan-ignore return.type
            'sortable' => true,
            'displayed_by_default' => true,
            'sort_alias' => static fn (Options $options): string => $options['alias'], // @phpstan-ignore return.type
            'search_alias' => static fn (Options $options): string => $options['alias'], // @phpstan-ignore return.type
        ]);
        $resolver->setAllowedTypes('id', 'string');
        $resolver->setAllowedValues('id', Validation::createCallable(
            new Length(max: 100, maxMessage: 'The column id "{{ value }}" is too long. It should have {{ limit }} character or less')
        ));
        $resolver->setAllowedTypes('alias', 'string');
        $resolver->setAllowedTypes('label', ['string', TranslatableInterface::class]);
        $resolver->setAllowedTypes('sortable', 'bool');
        $resolver->setAllowedTypes('displayed_by_default', 'bool');
        $resolver->setAllowedTypes('sort_alias', ['string', 'string[]']);
        $resolver->setNormalizer('sort_alias', static function (Options $options, string|array $value): string|array {
            // An empty value would sort nothing (or produce an invalid query)
            if ('' === $value || [] === $value || \in_array('', (array) $value, true)) {
                throw new InvalidOptionsException(\sprintf('The "sort_alias" option of the column "%s" must be a non-empty string or a non-empty array of non-empty strings.', $options['id'])); // @phpstan-ignore argument.type
            }

            return $value;
        });
        $resolver->setAllowedTypes('search_alias', 'string');

        /** @var CrudColumnResolvedOptions $resolvedOptions */
        $resolvedOptions = $resolver->resolve($options);
        $this->options = $resolvedOptions;
    }

    public function getId(): string
    {
        return $this->options['id'];
    }

    public function getAlias(): string
    {
        return $this->options['alias'];
    }

    public function getLabel(): string|TranslatableInterface
    {
        return $this->options['label'];
    }

    public function isSortable(): bool
    {
        return $this->options['sortable'];
    }

    public function isDisplayedByDefault(): bool
    {
        return $this->options['displayed_by_default'];
    }

    public function getSearchAlias(): string
    {
        return $this->options['search_alias'];
    }

    /**
     * @return string|array<string>
     */
    public function getSortAlias(): string|array
    {
        return $this->options['sort_alias'];
    }
}
