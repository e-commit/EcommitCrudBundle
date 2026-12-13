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

namespace Ecommit\CrudBundle\Tests\Form\Filter;

use Doctrine\ORM\QueryBuilder;
use Ecommit\CrudBundle\Form\Filter\TextFilter;
use Ecommit\CrudBundle\Form\Filter\TextMatch;
use Ecommit\CrudBundle\Form\Type\SearchFormType;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\EntityManyToOne;
use Ecommit\CrudBundle\Tests\Functional\App\Entity\Tag;
use Ecommit\CrudBundle\Tests\Functional\App\Form\Searcher\EntityToManyToOneSearcher;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class TextFilterTest extends AbstractFilterTestCase
{
    /**
     * @param array<string, mixed> $parametersExpected
     */
    #[DataProvider('getTestViewAndQueryBuilderProvider')]
    public function testViewAndQueryBuilder(?string $modelData, TextMatch $match, string $expectedViewData, ?string $whereExpected, array $parametersExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $modelData));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, [
            'match' => $match,
        ]);
        $view = $this->createFormAndGetFormView($crud);

        $this->assertSame($expectedViewData, $this->getVars($view->children['propertyName'])['value']);

        $this->checkQueryBuilder($crud, $whereExpected, $parametersExpected);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestViewAndQueryBuilderProvider(): array
    {
        return [
            // Null value
            [null, TextMatch::Contains, '', null, []],
            [null, TextMatch::EndsWith, '', null, []],
            [null, TextMatch::StartsWith, '', null, []],
            [null, TextMatch::Exact, '', null, []],

            // Empty value
            ['', TextMatch::Contains, '', null, []],
            ['', TextMatch::EndsWith, '', null, []],
            ['', TextMatch::StartsWith, '', null, []],
            ['', TextMatch::Exact, '', null, []],

            // Not empty value
            ['val', TextMatch::Contains, 'val', "e.name LIKE :value_text_propertyName ESCAPE '!'", ['value_text_propertyName' => '%val%']],
            ['val', TextMatch::EndsWith, 'val', "e.name LIKE :value_text_propertyName ESCAPE '!'", ['value_text_propertyName' => '%val']],
            ['val', TextMatch::StartsWith, 'val', "e.name LIKE :value_text_propertyName ESCAPE '!'", ['value_text_propertyName' => 'val%']],
            ['val', TextMatch::Exact, 'val', 'e.name = :value_text_propertyName', ['value_text_propertyName' => 'val']],

            // Escape
            ['v%a_l', TextMatch::Contains, 'v%a_l', "e.name LIKE :value_text_propertyName ESCAPE '!'", ['value_text_propertyName' => '%v!%a!_l%']],
            ['v!a\l', TextMatch::Contains, 'v!a\l', "e.name LIKE :value_text_propertyName ESCAPE '!'", ['value_text_propertyName' => '%v!!a\l%']],
            ['val\\', TextMatch::Contains, 'val\\', "e.name LIKE :value_text_propertyName ESCAPE '!'", ['value_text_propertyName' => '%val\\%']],
            ['v%a_l', TextMatch::Exact, 'v%a_l', 'e.name = :value_text_propertyName', ['value_text_propertyName' => 'v%a_l']],
        ];
    }

    public function testInvalidUtf8(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', "val\xff"));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class);

        $this->checkQueryBuilder($crud, null, []);
    }

    /**
     * @param array{match?: TextMatch, max_length?: int<1, max>|null} $options
     */
    #[DataProvider('getTestMaxLengthWithoutValidationProvider')]
    public function testMaxLengthWithoutValidation(string $value, array $options, bool $filterExpected): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', $value));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, array_merge([
            'autovalidate' => false,
        ], $options));

        if ($filterExpected) {
            $this->checkQueryBuilder($crud, "e.name LIKE :value_text_propertyName ESCAPE '!'", ['value_text_propertyName' => '%'.$value.'%']);
        } else {
            $this->checkQueryBuilder($crud, null, []);
        }
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestMaxLengthWithoutValidationProvider(): array
    {
        return [
            [str_repeat('é', 255), [], true],
            [str_repeat('é', 256), [], false],
            [str_repeat('é', 256), ['match' => TextMatch::Exact], false],
            ['éé', ['max_length' => 2], true],
            ['ééé', ['max_length' => 2], false],
            [str_repeat('é', 256), ['max_length' => 300], true],
            [str_repeat('é', 256), ['max_length' => null], true],
        ];
    }

    /**
     * @param array<string> $expectedNames
     */
    #[DataProvider('getTestLikeResultsProvider')]
    public function testLikeResults(string $value, TextMatch $match, array $expectedNames): void
    {
        $this->insertLikeEntities();

        $crud = $this->createCrud($this->createCrudConfig('e.name', $value));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, [
            'match' => $match,
        ]);
        $crud->build();

        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = $crud->getQueryBuilder();
        $names = $queryBuilder->select('e.name')->getQuery()->getSingleColumnResult();
        sort($names);
        $this->assertSame($expectedNames, $names);
    }

    /**
     * @param array<string> $expectedNames
     */
    #[DataProvider('getTestLikeResultsProvider')]
    public function testLikeResultsWithDbalQueryBuilder(string $value, TextMatch $match, array $expectedNames): void
    {
        $this->insertLikeEntities();

        $queryBuilder = $this->em->getConnection()->createQueryBuilder()
            ->select('e.name')
            ->from('entity_many_to_one', 'e');
        (new TextFilter())->updateQueryBuilder($queryBuilder, 'propertyName', $value, [ // @phpstan-ignore argument.type (Only the used options)
            'match' => $match,
            'search_alias' => 'e.name',
        ]);

        $names = $queryBuilder->executeQuery()->fetchFirstColumn();
        sort($names);
        $this->assertSame($expectedNames, $names);
    }

    /**
     * Property path ("."), called directly (e.g. by a searcher): the parameter name must be valid in DQL.
     */
    public function testParameterNameWithPropertyPath(): void
    {
        $this->insertLikeEntities();

        $queryBuilder = $this->em->getRepository(EntityManyToOne::class)->createQueryBuilder('e')->select('e.name');
        (new TextFilter())->updateQueryBuilder($queryBuilder, 'user.last-name', 'like_a_b', [ // @phpstan-ignore argument.type (Only the used options)
            'match' => TextMatch::Contains,
            'search_alias' => 'e.name',
        ]);

        $this->assertSame(['like_a_b'], $queryBuilder->getQuery()->getSingleColumnResult());
        $this->assertNotNull($queryBuilder->getParameter('value_text_user_last_name_'.hash('crc32b', 'user.last-name')));
    }

    /**
     * Two properties with the same name once the characters replaced ("user.last-name" and "user_last_name"): two parameters.
     */
    public function testParameterNamesOfSimilarProperties(): void
    {
        $this->insertLikeEntities();

        $queryBuilder = $this->em->getRepository(EntityManyToOne::class)->createQueryBuilder('e')->select('e.name')->orderBy('e.name');
        foreach (['user.last-name' => 'like_a_b', 'user_last_name' => 'like_a'] as $property => $value) {
            (new TextFilter())->updateQueryBuilder($queryBuilder, $property, $value, [ // @phpstan-ignore argument.type (Only the used options)
                'match' => TextMatch::Contains,
                'search_alias' => 'e.name',
            ]);
        }

        $this->assertCount(2, $queryBuilder->getParameters());
        $this->assertSame(['like_a_b'], $queryBuilder->getQuery()->getSingleColumnResult());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestLikeResultsProvider(): array
    {
        return [
            ['like_a_b', TextMatch::Contains, ['like_a_b']],
            ['like_50%', TextMatch::Contains, ['like_50%']],
            ['like_a!b', TextMatch::Contains, ['like_a!b']],
            ['like_c:\\', TextMatch::Contains, ['like_c:\x']],
            ['like_c:\\', TextMatch::StartsWith, ['like_c:\x']],
            ['like_', TextMatch::StartsWith, ['like_50%', 'like_500', 'like_a!b', 'like_a_b', 'like_axb', 'like_c:\x']],
            ['%', TextMatch::Contains, ['like_50%']],
            ['_', TextMatch::Contains, ['like_50%', 'like_500', 'like_a!b', 'like_a_b', 'like_axb', 'like_c:\x']],
            ['a_b', TextMatch::EndsWith, ['like_a_b']],
        ];
    }

    protected function insertLikeEntities(): void
    {
        $this->em->getConnection()->beginTransaction();

        /** @var Tag $tag */
        $tag = $this->em->getRepository(Tag::class)->find(2);
        foreach (['like_a_b', 'like_axb', 'like_50%', 'like_500', 'like_a!b', 'like_c:\x'] as $i => $name) {
            $this->em->persist(new EntityManyToOne(1000 + $i, $name, $tag));
        }
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('getTestBadOptionsProvider')]
    public function testBadOptions(array $options): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));

        $this->expectException(InvalidOptionsException::class);
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, $options); // @phpstan-ignore argument.type (Bad value)
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestBadOptionsProvider(): array
    {
        return [
            [['max_length' => 0]],
            [['max_length' => '255']],
            [['min_length' => -1]],
            [['match' => 'yes']],
            [['type' => \DateTime::class]],
            [['required' => 1]],
            [['label' => 5]],
        ];
    }

    public function testInvalidInput(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name', ['not-scalar']));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class);

        $this->checkQueryBuilder($crud, null, []);
    }

    #[DataProvider('getTestSubmitProvider')]
    public function testSubmit(?string $submittedData, ?string $expectedModelData, string $expectedViewData): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => $submittedData,
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertTrue($field->isValid());
        $this->assertSame($expectedModelData, $field->getData());
        $this->assertSame($expectedViewData, $field->getViewData());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestSubmitProvider(): array
    {
        return [
            [null, null, ''],
            ['', null, ''],
            ['val', 'val', 'val'],
        ];
    }

    public function testSubmitInvalidFormat(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => ['not-scalar'],
        ]);

        $field = $form->get('propertyName');
        $this->assertFalse($field->isSynchronized());
        $this->assertFalse($field->isValid());
        $this->assertNull($field->getData());
    }

    public function testSubmitInvalidMinLength(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, [
            'min_length' => 5,
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => 'val',
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertFalse($field->isValid());
        $this->assertSame('val', $field->getData());
    }

    public function testSubmitInvalidMaxLength(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, [
            'max_length' => 2,
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => 'val',
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertFalse($field->isValid());
        $this->assertSame('val', $field->getData());
    }

    /**
     * @param array<string, mixed>                                                                       $formOptions
     * @param array{validation_groups?: mixed, type_options?: array<string, mixed>, autovalidate?: bool} $options
     */
    #[DataProvider('getTestFilterConstraintsAreCheckedProvider')]
    public function testFilterConstraintsAreChecked(array $options, string $value, bool $expectedValid, array $formOptions = []): void
    {
        $crudConfig = $this->createCrudConfig('e.name')->setSearchForm(new EntityToManyToOneSearcher(), null, ['form_options' => $formOptions]);
        $crud = $this->createCrud($crudConfig);
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, $options);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => $value,
        ]);

        $this->assertSame($expectedValid, $form->get('propertyName')->isValid());
    }

    public function testFilterConstraintsAreCheckedWithValidationGroupsInFormType(): void
    {
        $formType = new class extends SearchFormType {
            public function configureOptions(OptionsResolver $resolver): void
            {
                parent::configureOptions($resolver);
                $resolver->setDefault('validation_groups', ['my_group']);
            }
        };
        $crud = $this->createCrud($this->createCrudConfig('e.name')->setSearchForm(new EntityToManyToOneSearcher(), $formType::class));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => str_repeat('a', 256),
        ]);

        $this->assertFalse($form->get('propertyName')->isValid());
    }

    /**
     * @return array<array<mixed>>
     */
    public static function getTestFilterConstraintsAreCheckedProvider(): array
    {
        $longValue = str_repeat('a', 256);
        $regex = new Assert\Regex('/^a+$/');
        $regexWithGroup = new Assert\Regex('/^a+$/', groups: ['my_group']);

        return [
            // Validation groups
            [['validation_groups' => ['my_group']], 'aaa', true],
            [['validation_groups' => ['my_group']], $longValue, false],
            [['validation_groups' => 'my_group'], $longValue, false],
            [['validation_groups' => ['my_group', 'Default']], $longValue, false],
            [['type_options' => ['validation_groups' => ['my_group']]], $longValue, false],
            [['validation_groups' => new Assert\GroupSequence(['my_group', 'other'])], $longValue, false],
            [['validation_groups' => 'date'], $longValue, false], // Name of a PHP function
            [[], $longValue, false, ['validation_groups' => ['my_group']]],
            [[], 'aaa', true, ['validation_groups' => ['my_group']]],
            [['validation_groups' => false], $longValue, true], // Validation disabled by the developer
            [[], $longValue, true, ['validation_groups' => false]],
            [[], $longValue, true, ['validation_groups' => static fn () => ['my_group']]], // Unknown groups
            [[], $longValue, false, ['validation_groups' => static fn () => ['my_group', 'Default']]],

            // Constraints in type_options
            [['type_options' => ['constraints' => [$regex]]], 'aaa', true],
            [['type_options' => ['constraints' => [$regex]]], 'bbb', false],
            [['type_options' => ['constraints' => [$regex]]], $longValue, false],
            [['type_options' => ['constraints' => $regex]], $longValue, false],
            [['type_options' => ['constraints' => [$regexWithGroup]], 'validation_groups' => ['my_group']], 'bbb', false],
            [['type_options' => ['constraints' => [$regexWithGroup]], 'validation_groups' => ['my_group']], $longValue, false],
            [['type_options' => ['constraints' => [$regex]], 'autovalidate' => false], 'bbb', false],
            [['type_options' => ['constraints' => [$regex]], 'autovalidate' => false], $longValue, true],

            // Without limit
            [['max_length' => null], $longValue, true],
        ];
    }

    public function testSubmitWithoutValidation(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, [
            'max_length' => 2,
            'autovalidate' => false,
        ]);

        $form = $this->createAndGetForm($crud);
        $form->submit([
            'propertyName' => 'val',
        ]);

        $field = $form->get('propertyName');
        $this->assertTrue($field->isSynchronized());
        $this->assertTrue($field->isValid());
        $this->assertSame('val', $field->getData());
        $this->assertSame('val', $field->getViewData());
    }

    public function testWithType(): void
    {
        $crud = $this->createCrud($this->createCrudConfig('e.name'));
        $this->getSearchFormBuilder($crud)->addFilter('propertyName', TextFilter::class, [
            'type' => TextareaType::class,
        ]);

        $view = $this->createFormAndGetFormView($crud);

        /** @var array{block_prefixes: array<string>, ...<string, mixed>} $vars */
        $vars = $view['propertyName']->vars;
        $this->assertContains('textarea', $vars['block_prefixes']);
    }
}
