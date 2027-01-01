<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\Contact;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\ContactController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\Customer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\CustomerExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\FaxExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\GuardedByClass;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\GuardedByName;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\GuardedListedExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\LetterExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\MailExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\OpenByClass;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\OpenByParentClass;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\OpenHistoryExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\OpenListedExtension;
use TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice\Party;
use TheCodingMachine\GraphQLite\Tests\Fixtures\UserAccess;

/** Two #[ExtendType] classes that add one field to a type, of which only one may have a guard. */
final class FieldAddedTwiceTest extends TestCase
{
    /** @param list<class-string> $classes In the order they are found */
    private function createSchema(array $classes, bool $isLogged = false, bool $isBuiltByHand = false): Schema
    {
        $factory = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer())))
            ->prodMode()
            ->addNamespace('Unused')
            ->setFinder(new StaticClassFinder([ContactController::class, Party::class, Customer::class, ...($isBuiltByHand ? [] : [Contact::class]), ...$classes]))
            ->setAuthenticationService(new UserAccess($isLogged))
            ->setAuthorizationService(new UserAccess($isLogged));
        if ($isBuiltByHand) {
            $factory->addTypeMapper(new StaticTypeMapper([
                Contact::class => new ObjectType(['name' => 'Contact', 'fields' => ['name' => Type::string()]]),
            ]));
        }

        return $factory->createSchema();
    }

    /** @return iterable<string, array{class-string, class-string}> */
    public static function extensionsOfOneType(): iterable
    {
        yield 'by name and by class' => [GuardedByName::class, OpenByClass::class];
        yield 'by class and by class' => [GuardedByClass::class, OpenByClass::class];
        yield 'by name and by a parent class without a type' => [GuardedByName::class, OpenByParentClass::class];
        yield 'by class and by a parent class without a type' => [GuardedByClass::class, OpenByParentClass::class];
    }

    /**
     * @param class-string $guarded
     * @param class-string $open
     */
    #[DataProvider('extensionsOfOneType')]
    public function testIsRefusedInEitherOrder(string $guarded, string $open): void
    {
        foreach ([[$guarded, $open], [$open, $guarded]] as $extensions) {
            foreach ([false, true] as $isBuiltByHand) {
                $schema = $this->createSchema($extensions, isBuiltByHand: $isBuiltByHand);

                foreach (['{ contact { phone } }', '{ contact { name } }', '{ customer { phone } }'] as $query) {
                    try {
                        GraphQL::executeQuery($schema, $query)->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
                        $this->fail('The type has the field of one of the two extensions');
                    } catch (DuplicateMappingException $e) {
                        $this->assertStringStartsWith("The field 'phone' is added to the type 'Contact' twice: by class '", $e->getMessage());
                        $this->assertStringContainsString("'" . $guarded . "'", $e->getMessage());
                        $this->assertStringContainsString("'" . $open . "'", $e->getMessage());
                    }
                }
            }
        }
    }

    public function testExtensionReplacesAFieldOfTheType(): void
    {
        $query = '{ contact { email } }';

        $this->assertSame(['data' => ['contact' => ['email' => 'own']]], GraphQL::executeQuery($this->createSchema([]), $query)->toArray());
        $this->assertSame(
            'You need to be logged to access this field',
            GraphQL::executeQuery($this->createSchema([GuardedByClass::class]), $query)->errors[0]?->getMessage(),
        );
        $this->assertSame(
            ['data' => ['contact' => ['email' => 'guarded']]],
            GraphQL::executeQuery($this->createSchema([GuardedByClass::class], true), $query)->toArray(),
        );
    }

    public function testExtensionReplacesAFieldThatAnotherAddedToTheParentType(): void
    {
        $schema = $this->createSchema([OpenByClass::class, CustomerExtension::class]);

        $this->assertSame(
            ['data' => ['contact' => ['phone' => 'open'], 'customer' => ['phone' => 'of the customer']]],
            GraphQL::executeQuery($schema, '{ contact { phone } customer { phone } }')->toArray(),
        );
    }

    /**
     * @param class-string $first
     * @param class-string $second
     */
    #[TestWith([FaxExtension::class, MailExtension::class, 'fax', 'mail'], 'by class and by name')]
    #[TestWith([FaxExtension::class, LetterExtension::class, 'fax', 'letter'], 'by class and by a parent class without a type')]
    public function testFieldInheritedFromAParentClassOfBothIsAddedOnce(string $first, string $second, string $firstField, string $secondField): void
    {
        foreach ([[$first, $second], [$second, $first]] as $extensions) {
            $schema = $this->createSchema($extensions);

            $this->assertSame(
                ['data' => ['contact' => [$firstField => $firstField, $secondField => $secondField]]],
                GraphQL::executeQuery($schema, '{ contact { ' . $firstField . ' ' . $secondField . ' } }')->toArray(),
            );

            foreach (['history', 'taxId'] as $field) {
                $query = '{ contact { ' . $field . ' } }';

                $this->assertSame('You need to be logged to access this field', GraphQL::executeQuery($schema, $query)->errors[0]?->getMessage());
                $this->assertSame(
                    ['data' => ['contact' => [$field => 'guarded']]],
                    GraphQL::executeQuery($this->createSchema($extensions, true), $query)->toArray(),
                );
            }

            $this->assertEqualsCanonicalizing(
                ['name', 'history', 'taxId', $firstField, $secondField],
                $this->createSchema($extensions, isBuiltByHand: true)->getType('Contact')->getFieldNames(),
            );
        }
    }

    /**
     * @param class-string $guarded
     * @param class-string $open
     */
    #[TestWith([FaxExtension::class, OpenHistoryExtension::class, 'history'], 'declared again')]
    #[TestWith([GuardedListedExtension::class, OpenListedExtension::class, 'taxId'], 'from getSourceFields()')]
    public function testFieldThatDiffersBelowAParentClassOfBothIsRefused(string $guarded, string $open, string $field): void
    {
        foreach ([[$guarded, $open], [$open, $guarded]] as $extensions) {
            try {
                GraphQL::executeQuery($this->createSchema($extensions), '{ contact { ' . $field . ' } }')->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS);
                $this->fail('The type has the field of one of the two extensions');
            } catch (DuplicateMappingException $e) {
                $this->assertStringStartsWith("The field '" . $field . "' is added to the type 'Contact' twice: by class '", $e->getMessage());
            }
        }
    }
}
