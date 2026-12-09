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
use Ecommit\CrudBundle\Form\DataTransformer\Entity\EntityToIdTransformer;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\Tag;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Exception\UnexpectedTypeException;

class EntityToIdTransformerTest extends AbstractEntityTransformerTestCase
{
    protected function createTransformer(QueryBuilder $queryBuilder, string $identifier, bool $throwExceptionIfValueNotFoundInReverse): EntityToIdTransformer
    {
        return new EntityToIdTransformer($queryBuilder, $identifier, $throwExceptionIfValueNotFoundInReverse);
    }

    public function testTransform(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false);

        $this->assertSame('3', $transformer->transform($this->em->find(Tag::class, 3)));
    }

    public function testTransformNullValue(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false);

        $this->assertNull($transformer->transform(null));
    }

    public function testTransformNotObject(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false);

        $this->expectException(UnexpectedTypeException::class);
        $transformer->transform('string'); // @phpstan-ignore argument.type (Bad value)
    }

    public function testReverseTransform(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false);

        $entity = $transformer->reverseTransform('3');
        $this->assertEquals($this->em->find(Tag::class, 3), $entity);
    }

    #[DataProvider('getTestReverseTransformNullValueProvider')]
    public function testReverseTransformNullValue(?string $value): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false);

        $this->assertNull($transformer->reverseTransform($value));
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestReverseTransformNullValueProvider(): array
    {
        return [
            [''],
            [null],
        ];
    }

    public function testReverseTransformNotScalar(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false);

        $this->expectException(TransformationFailedException::class);
        $this->assertEquals(new ArrayCollection(), $transformer->reverseTransform(['val'])); // @phpstan-ignore argument.type (Bad value)
    }

    public function testReverseTransformWithEntityNotFoundReturnsNull(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', false);

        $this->assertNull($transformer->reverseTransform('999999'));
    }

    public function testReverseTransformWithEntityNotFoundThrowsException(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'id', true);

        $this->expectException(TransformationFailedException::class);
        $this->expectExceptionMessage('The entity with key "999999" could not be found or is not unique');
        $transformer->reverseTransform('999999');
    }

    public function testReverseTransformNotUniqueReturnsNull(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'name', false);

        $this->assertNull($transformer->reverseTransform('tag_name'));
    }

    public function testReverseTransformNotUniqueThrowsException(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'name', true);

        $this->expectException(TransformationFailedException::class);
        $this->expectExceptionMessage('The entity with key "tag_name" could not be found or is not unique');
        $transformer->reverseTransform('tag_name');
    }

    public function testReverseTransformQueryError(): void
    {
        $queryBuilder = $this->em->getRepository(Tag::class)->createQueryBuilder('t')->select('t');
        $transformer = $this->createTransformer($queryBuilder, 'badIdentifier', false);

        $this->expectException(TransformationFailedException::class);
        $this->expectExceptionMessage('Tranformation: Query Error');
        $transformer->reverseTransform('3');
    }
}
