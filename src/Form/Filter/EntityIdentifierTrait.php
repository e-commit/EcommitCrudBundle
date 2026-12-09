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

use Doctrine\DBAL\Types\ConversionException;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Types\AbstractUidType;

trait EntityIdentifierTrait
{
    /**
     * UUID and ULID: converts the identifiers to the database format (binary with MySQL, SQLite...), like EntityType.
     *
     * @param class-string $class
     */
    private function convertIdentifiers(mixed $value, EntityManagerInterface $em, string $class, string $identifier): mixed
    {
        $typeName = $em->getClassMetadata($class)->getTypeOfField($identifier);
        if (null === $typeName) {
            return $value;
        }
        $configuration = $em->getConnection()->getConfiguration();
        if (method_exists($configuration, 'getTypeProvider')) { // @phpstan-ignore function.alreadyNarrowedType (Always true with DBAL >= 4.6)
            $type = $configuration->getTypeProvider()->get($typeName); // @phpstan-ignore method.nonObject (DBAL >= 4.6)
        } else { // @legacy DBAL < 4.6
            $type = Type::getType($typeName); // @phpstan-ignore staticMethod.deprecated (Deprecated since DBAL 4.6)
        }
        if (!$type instanceof AbstractUidType) {
            return $value;
        }

        $platform = $em->getConnection()->getDatabasePlatform();
        $convert = static function (mixed $id) use ($type, $platform): mixed {
            try {
                return $type->convertToDatabaseValue($id, $platform);
            } catch (ConversionException) {
                return $id; // Invalid identifier: no result
            }
        };

        return \is_array($value) ? array_map($convert, $value) : $convert($value);
    }
}
