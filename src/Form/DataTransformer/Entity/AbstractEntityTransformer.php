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

namespace Ecommit\CrudBundle\Form\DataTransformer\Entity;

use Doctrine\ORM\QueryBuilder;
use Ecommit\ScalarValues\ScalarValues;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;

/**
 * @internal
 *
 * @template TValue of object
 * @template TTransformedValue
 *
 * @implements DataTransformerInterface<TValue, TTransformedValue>
 */
abstract class AbstractEntityTransformer implements DataTransformerInterface
{
    protected PropertyAccessor $accessor;

    /**
     * @var array<string, TValue>
     */
    protected array $cachedResults = [];

    public function __construct(protected QueryBuilder $queryBuilder, protected string $identifier, protected bool $throwExceptionIfValueNotFoundInReverse)
    {
        $this->accessor = PropertyAccess::createPropertyAccessor();
    }

    /**
     * @param array<mixed>|bool|float|int|string $id
     */
    protected function getCacheHash(array|bool|float|int|string $id): string
    {
        if (\is_array($id)) {
            $id = ScalarValues::filterScalarValues($id);
            $id = array_map(static function (bool|float|int|string $child): string {
                return (string) $child; // Converts ids from integer to string => Parameters for transform and reverse functions must be identicals
            }, $id);
            sort($id);
        } else {
            $id = (string) $id;
        }

        return md5(serialize([
            spl_object_id($this->queryBuilder),
            $this->identifier,
            $id,
        ]));
    }
}
