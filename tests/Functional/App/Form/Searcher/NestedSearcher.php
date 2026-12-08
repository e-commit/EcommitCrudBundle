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

namespace Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher;

use Ecommit\CrudBundle\Crud\SearchFormBuilder;
use Ecommit\CrudBundle\Form\Searcher\AbstractSearcher;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Length;

/**
 * Searcher with an object (sub form).
 *
 * @extends AbstractSearcher<\Doctrine\ORM\QueryBuilder>
 */
class NestedSearcher extends AbstractSearcher
{
    public UserSearcher $user;

    public function __construct()
    {
        $this->user = new UserSearcher();
    }

    public function buildForm(SearchFormBuilder $builder, array $options): void
    {
        $userBuilder = $builder->getFormBuilder()->create('user', FormType::class, ['data_class' => UserSearcher::class]);
        $userBuilder->add('lastName', TextType::class, ['constraints' => [new Length(max: 10)]]);
        $builder->getFormBuilder()->add($userBuilder);
    }

    public function updateQueryBuilder($queryBuilder, array $options): void
    {
        $this->user->updateQueryBuilder($queryBuilder, $options);
        $this->user->lastName = 'modified'; // Must not be saved in session
    }
}
