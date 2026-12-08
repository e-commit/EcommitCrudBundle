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

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\QueryBuilder;
use Ecommit\ScalarValues\ScalarValues;
use Symfony\Bridge\Doctrine\Form\ChoiceList\ORMQueryBuilderLoader;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Exception\UnexpectedTypeException;

/**
 * @extends AbstractEntityTransformer<Collection<int, object>, array<string>>
 */
final class EntitiesToIdsTransformer extends AbstractEntityTransformer
{
    public function __construct(QueryBuilder $queryBuilder, string $identifier, bool $throwExceptionIfValueNotFoundInReverse, private int $maxResults)
    {
        parent::__construct($queryBuilder, $identifier, $throwExceptionIfValueNotFoundInReverse);
    }

    /**
     * @return array<string>
     */
    public function transform(mixed $value): mixed
    {
        if (null === $value) {
            return [];
        }

        if (!$value instanceof Collection) {
            throw new UnexpectedTypeException($value, Collection::class);
        }

        $results = [];
        foreach ($value as $entity) {
            /** @var int|string|\Stringable $identifier */
            $identifier = $this->accessor->getValue($entity, $this->identifier);

            $results[] = (string) $identifier;
        }

        return $results;
    }

    /**
     * @return Collection<int, object>
     */
    public function reverseTransform(mixed $value): mixed
    {
        $collection = new ArrayCollection();

        if ('' === $value || null === $value) {
            return $collection;
        }

        if (!\is_array($value)) {
            throw new TransformationFailedException('This collection must be an array');
        }
        $value = ScalarValues::filterScalarValues($value);

        if (0 === \count($value)) {
            return $collection;
        }
        $value = array_unique($value);
        if (\count($value) > $this->maxResults) {
            throw new TransformationFailedException(\sprintf('This collection should contain %s elements or less.', $this->maxResults));
        }

        $hash = $this->getCacheHash($value);
        if (\array_key_exists($hash, $this->cachedResults)) {
            $collection = $this->cachedResults[$hash];
        } else {
            // Result not in cache

            try {
                $queryBuilderLoader = new ORMQueryBuilderLoader($this->queryBuilder);

                /** @var array<object> $entities */
                $entities = $queryBuilderLoader->getEntitiesByIds($this->identifier, $value);
                foreach ($entities as $entity) {
                    $collection->add($entity);
                }
            } catch (\Exception $exception) {
                throw new TransformationFailedException('Tranformation: Query Error');
            }

            if ($collection->count() !== \count($value) && $this->throwExceptionIfValueNotFoundInReverse) {
                throw new TransformationFailedException('Entities not found');
            }

            $this->cachedResults[$hash] = $collection; // Saves result in cache
        }

        return $collection;
    }
}
