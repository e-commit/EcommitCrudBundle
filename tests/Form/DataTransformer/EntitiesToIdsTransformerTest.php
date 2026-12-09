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

namespace Ecommit\CrudBundle\Tests\Form\DataTransformer;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\QueryBuilder;
use Ecommit\CrudBundle\Form\DataTransformer\Entity\EntitiesToIdsTransformer;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\Tag;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Exception\UnexpectedTypeException;

class EntitiesToIdsTransformerTest extends AbstractEntityTransformerTestCase
{
    protected function createTransformer(QueryBuilder $queryBuilder, string $identifier, bool $throwExceptionIfValueNotFoundInReverse, int $maxResults): EntitiesToIdsTransformer
    {
        return new EntitiesToIdsTransformer($queryBuilder, $identifier, $throwExceptionIfValueNotFoundInReverse, $maxResults);
    }

    public function testTransform(): void
    {
        /** @var array<Tag> $tags */
        $tags = [$this->em->find(Tag::class, 1), $this->em->find(Tag::class, 3)];
        $collection = new ArrayCollection($tags);

        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $this->assertSame(['1', '3'], $transformer->transform($collection));
    }

    public function testTransformNullValue(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $this->assertSame([], $transformer->transform(null));
    }

    public function testTransformNotCollection(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $this->expectException(UnexpectedTypeException::class);
        $transformer->transform([]); // @phpstan-ignore argument.type (Bad value)
    }

    public function testReverseTransform(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $collection = $transformer->reverseTransform(['1', '3']);
        $this->assertEquals(new ArrayCollection([
            $this->em->find(Tag::class, 1),
            $this->em->find(Tag::class, 3),
        ]), $collection);
    }

    /**
     * @param array<mixed>|string|null $value
     */
    #[DataProvider('getTestReverseTransformNullValueProvider')]
    public function testReverseTransformNullValue(array|string|null $value): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $this->assertEquals(new ArrayCollection(), $transformer->reverseTransform($value)); // @phpstan-ignore argument.type (Submitted value)
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestReverseTransformNullValueProvider(): array
    {
        return [
            [''],
            [null],
            [[]],
        ];
    }

    public function testReverseTransformNotArray(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $this->expectException(TransformationFailedException::class);
        $this->assertEquals(new ArrayCollection(), $transformer->reverseTransform('string')); // @phpstan-ignore argument.type (Bad value)
    }

    public function testReverseTransformRemoveNotScalarValues(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $collection = $transformer->reverseTransform(['1', ['val'], '3']); // @phpstan-ignore argument.type (Bad value)
        $this->assertEquals(new ArrayCollection([
            $this->em->find(Tag::class, 1),
            $this->em->find(Tag::class, 3),
        ]), $collection);
    }

    public function testReverseTransformWithEntityNotFoundIgnore(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $collection = $transformer->reverseTransform(['1', '999999', '3']);
        $this->assertEquals(new ArrayCollection([
            $this->em->find(Tag::class, 1),
            $this->em->find(Tag::class, 3),
        ]), $collection);
    }

    public function testReverseTransformWithEntityNotFoundThrowsException(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', true, 10);

        $this->expectException(TransformationFailedException::class);
        $this->expectExceptionMessage('Entities not found');
        $transformer->reverseTransform(['1', '999999', '3']);
    }

    public function testReverseTransformWithAllEntitiesNotFoundIgnore(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $collection = $transformer->reverseTransform(['1000', '999999', '3000']);
        $this->assertEquals(new ArrayCollection(), $collection);
    }

    public function testReverseTransformWithAllEntitiesNotFoundThrowsException(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', true, 10);

        $this->expectException(TransformationFailedException::class);
        $this->expectExceptionMessage('Entities not found');
        $transformer->reverseTransform(['1000', '999999', '3000']);
    }

    public function testReverseTransformWithDuplicates(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 10);

        $collection = $transformer->reverseTransform(['1', '1', '3']);
        $this->assertEquals(new ArrayCollection([
            $this->em->find(Tag::class, 1),
            $this->em->find(Tag::class, 3),
        ]), $collection);
    }

    public function testReverseTransformMaxError(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false, 2);

        $this->expectException(TransformationFailedException::class);
        $this->expectExceptionMessage('This collection should contain 2 elements or less.');
        $transformer->reverseTransform(['1', '2', '3']);
    }

    public function testReverseTransformQueryError(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'badIdentifier', false, 10);

        $this->expectException(TransformationFailedException::class);
        $this->expectExceptionMessage('Tranformation: Query Error');
        $transformer->reverseTransform(['1', '1', '3']);
    }
}
