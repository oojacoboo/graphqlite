<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Attribute;
use DateTimeImmutable;
use Error;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\Argument;
use GraphQL\Type\Definition\BooleanType;
use GraphQL\Type\Definition\EnumType;
use GraphQL\Type\Definition\FloatType;
use GraphQL\Type\Definition\IDType;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\IntType;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\StringType;
use GraphQL\Type\Definition\UnionType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\FieldNotFoundException;
use TheCodingMachine\GraphQLite\FromSourceFieldsInterface;
use TheCodingMachine\GraphQLite\InvalidDocBlockRuntimeException;
use TheCodingMachine\GraphQLite\InvalidPrefetchMethodRuntimeException;
use TheCodingMachine\GraphQLite\MissingAttributeException;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\SchemaFactory;
use stdClass;
use TheCodingMachine\GraphQLite\Attributes\AbstractSourceField;
use TheCodingMachine\GraphQLite\Attributes\Autowire;
use TheCodingMachine\GraphQLite\Attributes\Exceptions\InvalidParameterException;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\HideParameter;
use TheCodingMachine\GraphQLite\Attributes\InjectUser;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\Prefetch;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Attributes\TestType as AttributesTestType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\PropertyPromotionInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\PropertyPromotionInputTypeWithoutGenericDoc;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerNoReturnType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithArrayParam;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithArrayReturnType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithBadSecurity;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithFailWith;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithInvalidInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithInvalidReturnType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithIterableReturnType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithNullableArray;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithParamDateTime;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithReturnDateTime;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithUnionInputParam;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestDeprecatedField;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestDoubleReturnTag;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestEnum;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestFieldBadInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestFieldBadOutputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestSelfType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestSourceFieldBadOutputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestSourceFieldBadOutputType2;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestSourceName;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestSourceNameType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeId;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeMissingAnnotation;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeMissingField;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeMissingReturnType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithDescriptions;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithFailWith;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithInvalidPrefetchMethod;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithMagicProperty;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithMagicPropertyType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithPrefetchMethods;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithSetPrefix;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithSourceFieldInterface;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeWithSourceFieldInvalidParameterAnnotation;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Middlewares\BadExpressionInSecurityException;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\MissingAuthorizationException;
use TheCodingMachine\GraphQLite\Middlewares\MissingMagicGetException;
use TheCodingMachine\GraphQLite\Parameters\InputTypeParameter;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Types\DateTimeType;
use TheCodingMachine\GraphQLite\Types\VoidType;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;

use function array_column;
use function array_keys;
use function array_map;
use function reset;
use function sprintf;
use function str_contains;

class FieldsBuilderTest extends AbstractQueryProvider
{
    public function testQueryProvider(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(11, $queries);
        $usersQuery = $queries['test'];
        $this->assertSame('test', $usersQuery->name);

        $this->assertCount(10, $usersQuery->args);
        $this->assertSame('int', $usersQuery->args[0]->name);
        $this->assertInstanceOf(NonNull::class, $usersQuery->args[0]->getType());
        $this->assertInstanceOf(IntType::class, $usersQuery->args[0]->getType()->getWrappedType());
        $this->assertInstanceOf(StringType::class, $usersQuery->args[7]->getType());
        $this->assertInstanceOf(NonNull::class, $usersQuery->args[1]->getType());
        $this->assertInstanceOf(ListOfType::class, $usersQuery->args[1]->getType()->getWrappedType());
        $this->assertInstanceOf(NonNull::class, $usersQuery->args[1]->getType()->getWrappedType()->getWrappedType());
        $this->assertInstanceOf(InputObjectType::class, $usersQuery->args[1]->getType()->getWrappedType()->getWrappedType()->getWrappedType());
        $this->assertInstanceOf(BooleanType::class, $usersQuery->args[2]->getType());
        $this->assertInstanceOf(FloatType::class, $usersQuery->args[3]->getType());
        $this->assertInstanceOf(DateTimeType::class, $usersQuery->args[4]->getType());
        $this->assertInstanceOf(DateTimeType::class, $usersQuery->args[5]->getType());
        $this->assertInstanceOf(NonNull::class, $usersQuery->args[6]->getType());
        $this->assertInstanceOf(StringType::class, $usersQuery->args[6]->getType()->getWrappedType());
        $this->assertSame('default', $usersQuery->args[6]->defaultValue);
        $this->assertInstanceOf(IDType::class, $usersQuery->args[8]->getType());
        $this->assertInstanceOf(EnumType::class, $usersQuery->args[9]->getType());
        $this->assertSame('TestObjectInput', $usersQuery->args[1]->getType()->getWrappedType()->getWrappedType()->getWrappedType()->name);

        $context = [
            'int' => 42,
            'string' => 'foo',
            'list' => [
                ['test' => '42'],
                ['test' => '12'],
            ],
            'boolean' => true,
            'float' => 4.2,
            'dateTimeImmutable' => new DateTimeImmutable('2017-01-01 01:01:01'),
            'dateTime' => new DateTimeImmutable('2017-01-01 01:01:01'),
            'id' => 42,
            'enum' => TestEnum::ON,
        ];

        $resolve = $usersQuery->resolveFn;
        $resolveInfo = $this->createMock(ResolveInfo::class);
        $result = $resolve(new stdClass(), $context, null, $resolveInfo);

        $this->assertInstanceOf(TestObject::class, $result);
        $this->assertSame('foo424212true4.22017010101010120170101010101default42on', $result->getTest());

        unset($context['string']); // Testing null default value
        $result = $resolve(new stdClass(), $context, null, $resolveInfo);

        $this->assertSame('424212true4.22017010101010120170101010101default42on', $result->getTest());
    }

    public function testMutations(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $mutations = $queryProvider->getOperations($controller, Operation::Mutation);

        $this->assertCount(2, $mutations);

        $testReturnMutation = $mutations['testReturn'];
        $this->assertSame('testReturn', $testReturnMutation->name);

        $resolve = $testReturnMutation->resolveFn;
        $result = $resolve(
            new stdClass(),
            ['testObject' => ['test' => '42']],
            null,
            $this->createMock(ResolveInfo::class),
        );

        $this->assertInstanceOf(TestObject::class, $result);
        $this->assertEquals('42', $result->getTest());

        $testVoidMutation = $mutations['testVoid'];
        $this->assertInstanceOf(VoidType::class, $testVoidMutation->getType());
    }

    public function testSubscriptions(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $subscriptions = $queryProvider->getOperations($controller, Operation::Subscription);

        $this->assertCount(2, $subscriptions);

        $testSubscribeSubscription = $subscriptions['testSubscribe'];
        $this->assertSame('testSubscribe', $testSubscribeSubscription->name);

        $testSubscribeWithInputSubscription = $subscriptions['testSubscribeWithInput'];
        $this->assertInstanceOf(IDType::class, $testSubscribeWithInputSubscription->getType());
    }

    public function testErrors(): void
    {
        $controller = new class {
            #[Query]
            public function test($noTypeHint): string
            {
                return 'foo';
            }
        };

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testTypeInDocBlock(): void
    {
        $controller = new class {
            #[Query]
            public function test(int $typeHintInDocBlock): string
            {
                return 'foo';
            }
        };

        $queryProvider = $this->getFieldsBuilder();
        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(1, $queries);
        $query = $queries['test'];

        $this->assertInstanceOf(NonNull::class, $query->args[0]->getType());
        $this->assertInstanceOf(IntType::class, $query->args[0]->getType()->getWrappedType());
        $this->assertInstanceOf(NonNull::class, $query->getType());
        $this->assertInstanceOf(StringType::class, $query->getType()->getWrappedType());
    }

    /**
     * Tests that the fields builder will fail when a parameter is missing it's generic docblock
     * definition, when required - an array, for instance, or could be a collection (List types)
     */
    public function testTypeMissingForPropertyPromotionWithoutGenericDoc(): void
    {
        $fieldsBuilder = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);

        $fieldsBuilder->getInputFields(
            PropertyPromotionInputTypeWithoutGenericDoc::class,
            'PropertyPromotionInputTypeWithoutGenericDocInput',
        );
    }

    /**
     * Tests that the fields builder will properly build an input type using property promotion
     * with the generic docblock defined on the constructor and not the property directly.
     */
    public function testTypeInDocBlockWithPropertyPromotion(): void
    {
        $fieldsBuilder = $this->getFieldsBuilder();

        // Techncially at this point, we already know it's working, since an exception would have been
        // thrown otherwise, requiring the generic type to be specified.
        // @see self::testTypeMissingForPropertyPromotionWithoutGenericDoc
        $inputFields = $fieldsBuilder->getInputFields(
            PropertyPromotionInputType::class,
            'PropertyPromotionInputTypeInput',
        );

        $this->assertCount(1, $inputFields);
        $this->assertEquals('amounts', reset($inputFields)->name);
    }

    public function testQueryProviderWithFixedReturnType(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(11, $queries);
        $fixedQuery = $queries['testFixReturnType'];

        $this->assertInstanceOf(IDType::class, $fixedQuery->getType());
    }

    public function testQueryProviderWithComplexFixedReturnType(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(11, $queries);
        $fixedQuery = $queries['testFixComplexReturnType'];

        $this->assertInstanceOf(NonNull::class, $fixedQuery->getType());
        $this->assertInstanceOf(ListOfType::class, $fixedQuery->getType()->getWrappedType());
        $this->assertInstanceOf(NonNull::class, $fixedQuery->getType()->getWrappedType()->getWrappedType());
        $this->assertInstanceOf(IDType::class, $fixedQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType());
    }

    public function testNameFromAnnotation(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $query = $queries['nameFromAnnotation'];

        $this->assertSame('nameFromAnnotation', $query->name);
    }

    public function testSourceField(): void
    {
        $controller = new TestType();

        $queryProvider = $this->getFieldsBuilder();

        $fields = $queryProvider->getFields($controller);

        $this->assertCount(5, $fields);

        $this->assertSame('customField', $fields['customField']->name);
        $this->assertSame('test', $fields['test']->name);
        // Test the "self" name resolution
        $this->assertSame('sibling', $fields['sibling']->name);
        $this->assertInstanceOf(NonNull::class, $fields['sibling']->getType());
        $this->assertInstanceOf(ObjectType::class, $fields['sibling']->getType()->getWrappedType());
        $this->assertSame('TestObject', $fields['sibling']->getType()->getWrappedType()->name);
        $this->assertSame('This is a test summary', $fields['test']->description);
        $this->assertSame('Test SourceField description', $fields['sibling']->description);
    }

    public function testSourceFieldOnSelfType(): void
    {
        $queryProvider = $this->getFieldsBuilder();

        $fields = $queryProvider->getSelfFields(TestSelfType::class);

        $this->assertCount(1, $fields);

        $this->assertSame('test', $fields['test']->name);
        $resolve = $fields['test']->resolveFn;
        $obj = new TestSelfType();
        $this->assertEquals('foo', $resolve($obj, [], null, $this->createMock(ResolveInfo::class)));
    }

    public function testLoggedInSourceField(): void
    {
        $authenticationService = new class implements AuthenticationServiceInterface {
            public function isLogged(): bool
            {
                return true;
            }

            public function getUser(): object|null
            {
                return new stdClass();
            }
        };
        $queryProvider = $this->createFactoryContext(
            $this->getTestObjectTypeMapper(),
            authenticationService: $authenticationService,
        )->fieldsBuilder;

        $fields = $queryProvider->getFields(new TestType());
        $this->assertCount(5, $fields);

        $this->assertSame('testBool', $fields['testBool']->name);
    }

    public function testRightInSourceField(): void
    {
        $authorizationService = new class implements AuthorizationServiceInterface {
            public function isAllowed(string $right, $subject = null): bool
            {
                return true;
            }
        };

        $queryProvider = $this->createFactoryContext(
            $this->getTestObjectTypeMapper(),
            authorizationService: $authorizationService,
        )->fieldsBuilder;

        $fields = $queryProvider->getFields(new TestType());
        $this->assertCount(5, $fields);

        $this->assertSame('testRight', $fields['testRight']->name);
    }

    public function testMissingTypeAnnotation(): void
    {
        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(MissingAttributeException::class);
        $queryProvider->getFields(new TestTypeMissingAnnotation());
    }

    public function testSourceFieldDoesNotExists(): void
    {
        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(FieldNotFoundException::class);
        $this->expectExceptionMessage('There is an issue with a #[SourceField] attribute in class "TheCodingMachine\GraphQLite\Tests\Fixtures\TestTypeMissingField": Could not find a public method, getter or property for field "notExists". Looked for: "TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject::notExists()", "TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject::getNotExists()", "TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject::isNotExists()", "TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject::$notExists"');
        $queryProvider->getFields(new TestTypeMissingField());
    }

    public function testSourceFieldHasMissingReturnType(): void
    {
        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For return type of TheCodingMachine\GraphQLite\Tests\Fixtures\TestObjectMissingReturnType::getTest, a type-hint is missing (or PHPDoc specifies a "mixed" type-hint). Please provide a better type-hint.');
        $queryProvider->getFields(new TestTypeMissingReturnType());
    }

    public function testSourceFieldIsId(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $fields = $queryProvider->getFields(new TestTypeId());
        $this->assertCount(1, $fields);

        $this->assertSame('test', $fields['test']->name);
        $this->assertInstanceOf(NonNull::class, $fields['test']->getType());
        $this->assertInstanceOf(IDType::class, $fields['test']->getType()->getWrappedType());
    }

    public function testFieldWithSetPrefixPresence(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $fields = $queryProvider->getFields(new TestTypeWithSetPrefix());
        $this->assertCount(2, $fields);

        $this->assertSame('settings', $fields['settings']->name);
        $this->assertSame('numberOfParameters', $fields['numberOfParameters']->name);
    }

    public function testFromSourceFieldsInterface(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $fields = $queryProvider->getFields(new TestTypeWithSourceFieldInterface());
        $this->assertCount(1, $fields);

        $this->assertSame('test', $fields['test']->name);
    }

    public function testDynamicSourceFieldsCanBeMagic(): void
    {
        $fields = $this->getFieldsBuilder()->getFields(
            new #[Type(class: TestObject::class)] class implements FromSourceFieldsInterface {
                public function __get(string $name): string
                {
                    return $name;
                }

                public function getSourceFields(): array
                {
                    return [
                        new SourceField(name: 'test'),
                        new MagicField(name: 'magic', outputType: 'String'),
                    ];
                }
            },
        );

        $this->assertSame(['test', 'magic'], array_keys($fields));
    }

    public function testSourceAndMagicFieldsAreReadInTheirOrder(): void
    {
        $fields = $this->getFieldsBuilder()->getFields(
            new #[Type(class: TestObject::class)]
            #[MagicField(name: 'first', outputType: 'String')]
            #[SourceField(name: 'test')]
            #[SourceField(name: 'sibling')]
            #[OtherSourceField(name: 'testBool')]
            #[MagicField(name: 'test', outputType: 'ID')]
            class {
                public function __get(string $name): string
                {
                    return $name;
                }
            },
        );

        // The last one of a name wins, and an attribute that only extends their base class is not GraphQLite's
        $this->assertSame(['first', 'test', 'sibling'], array_keys($fields));
        $this->assertSame('ID', $fields['test']->getType()->toString());
    }

    public function testQueryProviderWithIterableClass(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(11, $queries);
        $iterableQuery = $queries['arrayObject'];

        $this->assertSame('arrayObject', $iterableQuery->name);
        $this->assertInstanceOf(NonNull::class, $iterableQuery->getType());
        $this->assertInstanceOf(ListOfType::class, $iterableQuery->getType()->getWrappedType());
        $this->assertInstanceOf(NonNull::class, $iterableQuery->getType()->getWrappedType()->getWrappedType());
        $this->assertInstanceOf(ObjectType::class, $iterableQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType());
        $this->assertSame('TestObject', $iterableQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType()->name);
    }

    public function testQueryProviderWithIterableGenericClass(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(11, $queries);
        $iterableQuery = $queries['arrayObjectGeneric'];

        $this->assertSame('arrayObjectGeneric', $iterableQuery->name);
        $this->assertInstanceOf(NonNull::class, $iterableQuery->getType());
        $this->assertInstanceOf(ListOfType::class, $iterableQuery->getType()->getWrappedType());
        $this->assertInstanceOf(NonNull::class, $iterableQuery->getType()->getWrappedType()->getWrappedType());
        $this->assertInstanceOf(ObjectType::class, $iterableQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType());
        $this->assertSame('TestObject', $iterableQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType()->name);
    }

    public function testQueryProviderWithIterable(): void
    {
        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations(new TestController(), Operation::Query);

        $this->assertCount(11, $queries);
        $iterableQuery = $queries['iterable'];

        $this->assertSame('iterable', $iterableQuery->name);
        $this->assertInstanceOf(NonNull::class, $iterableQuery->getType());
        $this->assertInstanceOf(ListOfType::class, $iterableQuery->getType()->getWrappedType());
        $this->assertInstanceOf(NonNull::class, $iterableQuery->getType()->getWrappedType()->getWrappedType());
        $this->assertInstanceOf(ObjectType::class, $iterableQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType());
        $this->assertSame('TestObject', $iterableQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType()->name);
    }

    public function testQueryProviderWithIterableGeneric(): void
    {
        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations(new TestController(), Operation::Query);

        $this->assertCount(11, $queries);
        $iterableQuery = $queries['iterableGeneric'];

        $this->assertSame('iterableGeneric', $iterableQuery->name);
        $this->assertInstanceOf(NonNull::class, $iterableQuery->getType());
        $this->assertInstanceOf(ListOfType::class, $iterableQuery->getType()->getWrappedType());
        $this->assertInstanceOf(NonNull::class, $iterableQuery->getType()->getWrappedType()->getWrappedType());
        $this->assertInstanceOf(ObjectType::class, $iterableQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType());
        $this->assertSame('TestObject', $iterableQuery->getType()->getWrappedType()->getWrappedType()->getWrappedType()->name);
    }

    public function testNoReturnTypeError(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For return type of TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerNoReturnType::test, a type-hint is missing (or PHPDoc specifies a "mixed" type-hint). Please provide a better type-hint.');
        $queryProvider->getOperations(new TestControllerNoReturnType(), Operation::Query);
    }

    public function testQueryProviderWithUnion(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(11, $queries);
        $unionQuery = $queries['union'];

        $this->assertInstanceOf(NonNull::class, $unionQuery->getType());
        $this->assertInstanceOf(UnionType::class, $unionQuery->getType()->getWrappedType());
        $this->assertInstanceOf(ObjectType::class, $unionQuery->getType()->getWrappedType()->getTypes()[0]);
        $this->assertSame('TestObject', $unionQuery->getType()->getWrappedType()->getTypes()[0]->name);
        $this->assertInstanceOf(ObjectType::class, $unionQuery->getType()->getWrappedType()->getTypes()[1]);
        $this->assertSame('TestObject2', $unionQuery->getType()->getWrappedType()->getTypes()[1]->name);
    }

    public function testQueryProviderWithInvalidInputType(): void
    {
        $controller = new TestControllerWithInvalidInputType();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For parameter $foo, in TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithInvalidInputType::test, cannot map class "Throwable" to a known GraphQL input type. Are you missing a #[Factory] attribute? If you have a #[Factory] attribute, is it in a namespace analyzed by GraphQLite?');
        $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testQueryProviderWithInvalidReturnType(): void
    {
        $controller = new TestControllerWithInvalidReturnType();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For return type of TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithInvalidReturnType::test, cannot map class "Exception" to a known GraphQL type. Check your TypeMapper configuration.');
        $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testQueryProviderWithIterableReturnType(): void
    {
        $controller = new TestControllerWithIterableReturnType();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For return type of TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithIterableReturnType::test, "\ArrayObject" is iterable. Please provide a more specific type. For instance: \ArrayObject|User[].');
        $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testQueryProviderWithArrayReturnType(): void
    {
        $controller = new TestControllerWithArrayReturnType();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For return type of TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithArrayReturnType::test, please provide an additional @return in the PHPDoc block to further specify the return type of array. For instance: @return string[]');
        $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testQueryProviderWithIterableParams(): void
    {
        $controller = new TestControllerWithArrayParam();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For parameter $params, in TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithArrayParam::test, please provide an additional @param in the PHPDoc block to further specify the type of the iterable. For instance: @param string[] $params.');
        $queryProvider->getOperations($controller, Operation::Query);
    }

    // Test disabled because we cannot assume that by providing a more specific type, we will be able to handle the iterable.
    /*public function testQueryProviderWithIterableParams(): void
    {
        $controller = new TestControllerWithIterableParam();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For parameter $params, in TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithIterableParam::test, "\ArrayObject" is iterable. Please provide a more specific type. For instance: \ArrayObject|User[].');
        $queryProvider->getOperations($controller, Operation::Query);
    }*/

    public function testFailWith(): void
    {
        $controller = new TestControllerWithFailWith();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(1, $queries);
        $query = $queries['testFailWith'];
        $this->assertSame('testFailWith', $query->name);

        $resolve = $query->resolveFn;
        $result = $resolve(new stdClass(), [], null, $this->createMock(ResolveInfo::class));

        $this->assertNull($result);

        $this->assertInstanceOf(ObjectType::class, $query->getType());
    }

    public function testSourceFieldWithFailWith(): void
    {
        $controller = new TestTypeWithFailWith();

        $queryProvider = $this->getFieldsBuilder();

        $fields = $queryProvider->getFields($controller);

        $this->assertCount(1, $fields);

        $this->assertSame('test', $fields['test']->name);
        $this->assertInstanceOf(StringType::class, $fields['test']->getType());

        $resolve = $fields['test']->resolveFn;
        $result = $resolve(new stdClass(), [], null, $this->createMock(ResolveInfo::class));

        $this->assertNull($result);

        $this->assertInstanceOf(StringType::class, $fields['test']->getType());
    }

    public function testSourceFieldBadOutputTypeException(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $this->expectException(CannotMapTypeExceptionInterface::class);
        $this->expectExceptionMessage('For #[SourceField] "test" declared in "TheCodingMachine\GraphQLite\Tests\Fixtures\TestSourceFieldBadOutputType", Unknown type "NotExists"');
        $queryProvider->getFields(new TestSourceFieldBadOutputType());
    }

    public function testSourceFieldBadOutputType2Exception(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $this->expectException(CannotMapTypeExceptionInterface::class);
        $this->expectExceptionMessage('For #[SourceField] "test" declared in "TheCodingMachine\GraphQLite\Tests\Fixtures\TestSourceFieldBadOutputType2", Syntax Error: Expected ], found <EOF>');
        $queryProvider->getFields(new TestSourceFieldBadOutputType2());
    }

    public function testBadOutputTypeException(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $this->expectException(CannotMapTypeExceptionInterface::class);
        $this->expectExceptionMessage('For return type of TheCodingMachine\GraphQLite\Tests\Fixtures\TestFieldBadOutputType::test, Unknown type "NotExists"');
        $queryProvider->getFields(new TestFieldBadOutputType());
    }

    public function testBadInputTypeException(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $this->expectException(CannotMapTypeExceptionInterface::class);
        $this->expectExceptionMessage('For parameter $input, in TheCodingMachine\GraphQLite\Tests\Fixtures\TestFieldBadInputType::testInput, Unknown type "NotExists"');
        $queryProvider->getFields(new TestFieldBadInputType());
    }

    public function testDoubleReturnException(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        $this->expectException(InvalidDocBlockRuntimeException::class);
        $this->expectExceptionMessage('Method TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\TestDoubleReturnTag::test has several @return annotations.');
        $queryProvider->getFields(new TestDoubleReturnTag());
    }

    public function testMissingArgument(): void
    {
        $controller = new TestController();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(11, $queries);
        $usersQuery = $queries['test'];
        $context = [];

        $resolve = $usersQuery->resolveFn;
        $resolveInfo = $this->createMock(ResolveInfo::class);

        $this->expectException(MissingArgumentException::class);
        $this->expectExceptionMessage("Expected argument 'int' was not provided in GraphQL query/mutation/field 'test' used in method 'TheCodingMachine\GraphQLite\Tests\Fixtures\TestController::test()'");
        $resolve(new stdClass(), $context, null, $resolveInfo);
    }

    public function testEmptyParametersForDecorator(): void
    {
        $queryProvider = $this->getFieldsBuilder();
        // Let's test that a decorator with no parameter is working.
        $this->assertSame([], $queryProvider->getParametersForDecorator(new ReflectionMethod(SchemaFactory::class, 'devMode')));
    }

    public function testInvalidPrefetchMethod(): void
    {
        $controller = new TestTypeWithInvalidPrefetchMethod();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(InvalidPrefetchMethodRuntimeException::class);
        $this->expectExceptionMessage('#[Prefetch] attribute on parameter $data in TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\TestTypeWithInvalidPrefetchMethod::test specifies a callable that is invalid: Method TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\TestTypeWithInvalidPrefetchMethod::notExists wasn\'t found or isn\'t accessible.');
        $queryProvider->getFields($controller);
    }

    public function testPrefetchMethod(): void
    {
        $controller = new TestTypeWithPrefetchMethods();

        $queryProvider = $this->getFieldsBuilder();

        $fields = $queryProvider->getFields($controller);
        $testField = $fields['test'];

        $this->assertSame('test', $testField->name);

        $this->assertCount(4, $testField->args);
        $this->assertSame('arg1', $testField->args[0]->name);
        $this->assertSame('arg2', $testField->args[1]->name);
        $this->assertSame('arg3', $testField->args[2]->name);
        $this->assertSame('arg4', $testField->args[3]->name);
    }

    public function testOutputTypeArgumentDescription(): void
    {
        $controller = new TestTypeWithDescriptions();

        $queryProvider = $this->getFieldsBuilder();

        $fields = $queryProvider->getFields($controller);
        $testField = $fields['customField'];

        $this->assertCount(1, $testField->args);
        $this->assertSame('arg1', $testField->args[0]->name);
        $this->assertSame('Test argument description', $testField->args[0]->description);
    }

    /**
     * A malformed expression is now rejected while the schema is built, rather than on the first
     * request that happens to touch the field.
     */
    public function testSecurityBadQuery(): void
    {
        $controller = new TestControllerWithBadSecurity();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(BadExpressionInSecurityException::class);
        $this->expectExceptionMessage('The expression in the #[Security] attribute of "TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithBadSecurity::testBadSecurity()" is not valid: Unexpected token "name" of value "is" around position 6 for expression `this is not valid expression language`. Expression: "this is not valid expression language".');

        $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testQueryProviderWithNullableArray(): void
    {
        $controller = new TestControllerWithNullableArray();

        $queryProvider = $this->getFieldsBuilder();

        $queries = $queryProvider->getOperations($controller, Operation::Query);

        $this->assertCount(1, $queries);
        $usersQuery = $queries['test'];
        $this->assertSame('test', $usersQuery->name);

        $this->assertInstanceOf(NonNull::class, $usersQuery->args[0]->getType());
        $this->assertInstanceOf(ListOfType::class, $usersQuery->args[0]->getType()->getWrappedType());
        $this->assertInstanceOf(IntType::class, $usersQuery->args[0]->getType()->getWrappedType()->getWrappedType());
        $this->assertInstanceOf(NonNull::class, $usersQuery->getType());
        $this->assertInstanceOf(ListOfType::class, $usersQuery->getType()->getWrappedType());
        $this->assertInstanceOf(IntType::class, $usersQuery->getType()->getWrappedType()->getWrappedType());
    }

    public function testQueryProviderWithParamDateTime(): void
    {
        $controller = new TestControllerWithParamDateTime();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For parameter $dateTime, in TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithParamDateTime::test, type-hinting against DateTime is not allowed. Please use the DateTimeImmutable type instead.');
        $queries = $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testQueryProviderWithReturnDateTime(): void
    {
        $controller = new TestControllerWithReturnDateTime();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For return type of TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithReturnDateTime::test, type-hinting against DateTime is not allowed. Please use the DateTimeImmutable type instead.');
        $queries = $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testQueryProviderWithUnionInputParam(): void
    {
        $controller = new TestControllerWithUnionInputParam();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For parameter $testObject, in TheCodingMachine\GraphQLite\Tests\Fixtures\TestControllerWithUnionInputParam::test, parameter is type-hinted to "\TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject|\TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject2". Type-hinting a parameter to a union type is forbidden in GraphQL. Only return types can be union types.');
        $queries = $queryProvider->getOperations($controller, Operation::Query);
    }

    public function testParameterAnnotationOnNonExistingParameterInSourceField(): void
    {
        $controller = new TestTypeWithSourceFieldInvalidParameterAnnotation();

        $queryProvider = $this->getFieldsBuilder();

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('Could not find parameter "id" declared in attribute "TheCodingMachine\\GraphQLite\\Attributes\\HideParameter". This attribute is itself declared in a SourceField attribute targeting resolver "TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\TestObject::getSibling()".');
        $fields = $queryProvider->getFields($controller);
    }

    public function testParameterAttributesOnNonExistingParameterInSourceField(): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('This attribute is itself declared in a SourceField attribute targeting resolver "' . TestObject::class . '::getSibling()"');
        // An attribute without a library interface is no exception
        $this->getFieldsBuilder()->getFields(new #[Type(class: TestObject::class), SourceField(name: 'sibling', parameterAttributes: ['id' => [new stdClass()]])] class {
        });
    }

    public function testParameterAttributesOfASourceFieldWithoutParameters(): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('Could not find parameter "id" declared in attribute "' . HideParameter::class . '"');
        $this->getFieldsBuilder()->getFields(new #[Type(class: TestObject::class), SourceField(name: 'test', parameterAttributes: ['id' => [new HideParameter()]])] class {
        });
    }

    /** @param class-string $attribute */
    #[TestWith(['autowire', Autowire::class])]
    #[TestWith(['hideParameter', HideParameter::class])]
    #[TestWith(['injectUser', InjectUser::class])]
    #[TestWith(['prefetch', Prefetch::class])]
    #[TestWith(['useInputType', UseInputType::class])]
    #[TestWith(['ofAnotherPackage', ForParameter::class])]
    #[TestWith(['withoutTargets', ForParameterWithoutTargets::class])]
    public function testAParameterAttributeOnAMethodIsRefused(string $method, string $attribute): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage(sprintf('#[%s] is on %s::%s(). Put it on the parameter it is for.', (new ReflectionClass($attribute))->getShortName(), ParameterAttributesOnMethods::class, $method));
        $this->getFieldsBuilder()->getParameters(new ReflectionMethod(ParameterAttributesOnMethods::class, $method));
    }

    /**
     * What an attribute of GraphQLite 8 looks like without its interface; on the method, nothing would read it
     *
     * @param class-string $attribute
     */
    #[TestWith(['namesItsParameter', NamesItsParameter::class])]
    #[TestWith(['namesItsParameterForEveryTarget', NamesItsParameterForEveryTarget::class])]
    public function testAnAttributeThatNamesItsParameterIsRefusedOnAMethod(string $method, string $attribute): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage(sprintf(
            '#[%s] is on %s::%s(). Put it on the parameter it is for. GraphQLite 9 does not call its getTarget(). '
            . 'If the attribute is for the method, rename or remove getTarget().',
            (new ReflectionClass($attribute))->getShortName(),
            ParameterAttributesOnMethods::class,
            $method,
        ));
        $this->getFieldsBuilder()->getParameters(new ReflectionMethod(ParameterAttributesOnMethods::class, $method));
    }

    /** Its parent's targets do not make it an attribute, so what it names cannot be asked */
    public function testAnAttributeWithTargetThatPhpCannotBuildIsRefusedOnAMethod(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Attempting to use non-attribute class "' . NamesItsParameterByItsParent::class . '" as attribute');
        $this->getFieldsBuilder()->getParameters(new ReflectionMethod(ParameterAttributesOnMethods::class, 'namesItsParameterByItsParent'));
    }

    public function testAnAttributeOfASourceFieldThatNamesItsParameterIsRefused(): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('The attributes of #[SourceField(name: "text")] must be attributes of the field, and ' . NamesItsParameter::class
            . ' is for a parameter of ' . SourceWithParameters::class . '::getText(). Pass it as parameterAttributes: ["parameterName" => [...]]. '
            . 'GraphQLite 9 does not call its getTarget(). If the attribute is for the field, rename or remove getTarget().');
        $this->getFieldsBuilder()->getFields(new #[Type(class: SourceWithParameters::class), SourceField(name: 'text', attributes: [new Logged(), new NamesItsParameter('mark')])] class {
        });
    }

    public function testAnAttributeOfASourceFieldOrMagicFieldMayNameNoParameter(): void
    {
        $fields = $this->getFieldsBuilder()->getFields(
            new
            #[Type(class: SourceWithParameters::class)]
            #[SourceField(name: 'text', attributes: [new NamesItsParameter('CAN_READ')])]
            #[MagicField(name: 'magic', outputType: 'String', attributes: [new NamesItsParameter('mark')])]
            class {
                public function __get(string $name): string
                {
                    return $name;
                }
            },
        );

        $this->assertSame(['text', 'magic'], array_keys($fields));
        $this->assertSame(['length', 'mark'], array_column($fields['text']->args, 'name'));
    }

    public function testAnAttributeThatNamesItsParameterIsReadOnTheParameter(): void
    {
        $parameters = $this->getFieldsBuilder()->getParameters(new ReflectionMethod(ParameterAttributesOnMethods::class, 'namesItsParameterOnTheParameter'));

        $this->assertInstanceOf(InputTypeParameter::class, $parameters['email']);
    }

    #[TestWith(['forBothOnMethod'])]
    #[TestWith(['namesNoParameter'])]
    #[TestWith(['withTargetOnlyForMethods'])]
    #[TestWith(['withTargetOfAnotherType'])]
    #[TestWith(['withTargetOfAnArgument'])]
    #[TestWith(['withPrivateTarget'])]
    public function testAnAttributeForMethodsIsAllowedOnAMethod(string $method): void
    {
        $parameters = $this->getFieldsBuilder()->getParameters(new ReflectionMethod(ParameterAttributesOnMethods::class, $method));

        $this->assertInstanceOf(InputTypeParameter::class, $parameters['email']);
    }

    public function testSourceFieldTakesParameterAttributes(): void
    {
        $arguments = [];
        foreach (
            [
                new #[Type(class: SourceWithParameters::class), SourceField(name: 'text')] class {
                },
                new #[Type(class: SourceWithParameters::class), SourceField(name: 'text', parameterAttributes: ['length' => [new HideParameter()], 'mark' => [new UseInputType('ID')]])] class {
                },
            ] as $controller
        ) {
            $arguments[] = array_map(
                static fn (Argument $argument): string => $argument->name . ': ' . $argument->getType(),
                $this->getFieldsBuilder()->getFields($controller)['text']->args,
            );
        }

        $this->assertSame([['length: Int!', 'mark: String!'], ['mark: ID']], $arguments);
    }

    public function testMagicField(): void
    {
        $controller = new TestTypeWithMagicProperty();

        $queryProvider = $this->getFieldsBuilder();

        $fields = $queryProvider->getFields($controller);

        $this->assertCount(1, $fields);
        $query = $fields['foo'];
        $this->assertSame('foo', $query->name);
        $this->assertSame('Test MagicField description', $query->description);

        $resolve = $query->resolveFn;
        $result = $resolve(new TestTypeWithMagicProperty(), [], null, $this->createMock(ResolveInfo::class));

        $this->assertSame('foo', $result);

        $this->expectException(MissingMagicGetException::class);
        $this->expectExceptionMessage('You cannot use a #[MagicField] attribute on an object that does not implement the __get() magic method. The class stdClass must implement a __get() method.');
        $result = $resolve(new stdClass(), [], null, $this->createMock(ResolveInfo::class));
    }

    public function testProxyClassWithMagicPropertyOfPhpType(): void
    {
        $controller = new TestTypeWithMagicPropertyType();

        $queryProvider = $this->getFieldsBuilder();

        $fields = $queryProvider->getFields($controller);

        $query = $fields['foo'];
        $this->assertSame('foo', $query->name);

        $resolve = $query->resolveFn;
        $result = $resolve(new TestTypeWithMagicProperty(), [], null, $this->createMock(ResolveInfo::class));

        $this->assertSame('foo', $result);
    }

    public function testSourceNameInSourceAndMagicFields(): void
    {
        $controller = new TestSourceNameType();
        $queryProvider = $this->getFieldsBuilder();
        $fields = $queryProvider->getFields($controller);
        $source = new TestSourceName('foo value', 'bar value');

        $this->assertCount(2, $fields);

        $query = $fields['foo2'];
        $this->assertSame('foo2', $query->name);
        $resolve = $query->resolveFn;
        $result = $resolve($source, [], null, $this->createMock(ResolveInfo::class));
        $this->assertSame('foo value', $result);

        $query = $fields['bar2'];
        $this->assertSame('bar2', $query->name);
        $resolve = $query->resolveFn;
        $result = $resolve($source, [], null, $this->createMock(ResolveInfo::class));
        $this->assertSame('bar value', $result);
    }

    public function testDeprecationInDocblock(): void
    {
        $fieldsBuilder = $this->getFieldsBuilder();
        $inputFields = $fieldsBuilder->getFields(
            new TestDeprecatedField(),
            'Test',
        );

        $this->assertCount(2, $inputFields);

        $this->assertEquals('this is deprecated', $inputFields['deprecatedField']->deprecationReason);
        $this->assertTrue( $inputFields['deprecatedField']->isDeprecated());
        $this->assertNull( $inputFields['name']->deprecationReason);
        $this->assertFalse( $inputFields['name']->isDeprecated());
    }

    public function testAnUnknownOutputTypeOfAPropertyIsReportedWithoutItsLocation(): void
    {
        try {
            $this->getFieldsBuilder()->getFields(new class {
                #[Field(outputType: '[NotExists]')]
                public array $test = [];
            });
            $this->fail('The unknown type was accepted');
        } catch (CannotMapTypeExceptionInterface $e) {
            $this->assertSame('Unknown type "NotExists"', $e->getMessage());
        }
    }

    /** @param class-string<object> $class */
    #[DataProvider('provideFieldsDeclaredTwice')]
    public function testAFieldDeclaredTwiceIsRefused(string $class, bool $isInput, string $message): void
    {
        $this->expectException(DuplicateMappingException::class);
        $this->expectExceptionMessage($message);

        if ($isInput) {
            $this->getFieldsBuilder()->getInputFields($class, 'Input');
        } else {
            $this->getFieldsBuilder()->getSelfFields($class);
        }
    }

    /** @return iterable<string, array{class-string<object>, bool, string}> */
    public static function provideFieldsDeclaredTwice(): iterable
    {
        yield 'property and method' => [
            PropertyAndMethodOfOneName::class,
            false,
            "The query/mutation/field 'title' is declared twice in class '" . PropertyAndMethodOfOneName::class . "'. First in '" . PropertyAndMethodOfOneName::class . "::title', second in '" . PropertyAndMethodOfOneName::class . "::getTitle()'",
        ];
        yield 'property and setter of an input' => [
            PropertyAndMethodOfOneName::class,
            true,
            "The query/mutation/field 'title' is declared twice in class '" . PropertyAndMethodOfOneName::class . "'. First in '" . PropertyAndMethodOfOneName::class . "::title', second in '" . PropertyAndMethodOfOneName::class . "::setTitle()'",
        ];
        yield 'one method' => [
            MethodWithOneNameTwice::class,
            false,
            "The query/mutation/field 'title' is declared twice in '" . MethodWithOneNameTwice::class . "::getTitle()'",
        ];
        yield 'one property' => [
            PropertyWithOneNameTwice::class,
            false,
            "The query/mutation/field 'title' is declared twice in '" . PropertyWithOneNameTwice::class . "::title'",
        ];
    }

    public function testTheLastOfTwoFieldsOnOneInputPropertyWins(): void
    {
        $fields = $this->getFieldsBuilder()->getInputFields(PropertyWithOneNameTwice::class, 'Input');

        $this->assertSame(['title'], array_keys($fields));
        $this->assertSame('Second', $fields['title']->description);
    }

    public function testAFieldLeftOutByAMiddlewareIsNoDuplicate(): void
    {
        $schema = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
            ->addNamespace('Unused')
            ->setFinder(new StaticClassFinder([ControllerWithOneNameTwice::class]))
            ->setAuthenticationService(new VoidAuthenticationService())
            ->setAuthorizationService(new VoidAuthorizationService())
            ->addFieldMiddleware(new class implements FieldMiddlewareInterface {
                public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
                {
                    return str_contains($field->getOriginalResolver()->toString(), 'oldStatus') ? null : $field;
                }
            })
            ->createSchema();

        $this->assertSame(['data' => ['status' => 'new']], GraphQL::executeQuery($schema, '{ status }')->toArray());
        $this->assertSame(['status'], array_keys($schema->getQueryType()->getFields()));
    }

    public function testAPrivatePropertyOfAParentClassIsAnInputField(): void
    {
        $fields = $this->getFieldsBuilder()->getInputFields(ChildOfPrivateProperty::class, 'Input');

        $this->assertSame(['title', 'secret'], array_keys($fields));
        $this->assertSame('String!', $fields['secret']->getType()->toString());
        // The child's own field wins
        $this->assertSame('Int!', $fields['title']->getType()->toString());
    }

    #[DataProvider('provideMembersNoSourceFieldReads')]
    public function testASourceFieldOnlyReadsPublicMembersOfTheObject(string $name): void
    {
        $class = SourceWithHiddenMembers::class;
        $this->expectException(FieldNotFoundException::class);
        $this->expectExceptionMessage('Could not find a public method, getter or property for field "' . $name . '". Looked for: "' . $class . '::' . $name . '()"');
        $this->getFieldsBuilder()->getFields(new #[Type(class: SourceWithHiddenMembers::class)] class ($name) implements FromSourceFieldsInterface {
            public function __construct(private readonly string $name)
            {
            }

            public function getSourceFields(): array
            {
                return [new SourceField(name: 'amount', sourceName: $this->name)];
            }
        });
    }

    /** @return iterable<string, array{string}> */
    public static function provideMembersNoSourceFieldReads(): iterable
    {
        yield 'private method, although __call() would answer' => ['total'];
        yield 'protected getter' => ['tax'];
        yield 'protected property' => ['discount'];
        yield 'static property' => ['rate'];
    }

    public function testASourceFieldSkipsAPrivateMethodForAPublicGetterOrProperty(): void
    {
        $fields = $this->getFieldsBuilder()->getFields(
            new #[Type(class: SourceWithHiddenMembers::class), SourceField(name: 'fee'), SourceField(name: 'note')] class {
            },
        );
        $resolveInfo = $this->createMock(ResolveInfo::class);

        $this->assertSame(1, ($fields['fee']->resolveFn)(new SourceWithHiddenMembers(), [], null, $resolveInfo));
        $this->assertSame('public', ($fields['note']->resolveFn)(new SourceWithHiddenMembers(), [], null, $resolveInfo));
    }

    public function testAMissingSourceFieldNamesTheConfiguredGetters(): void
    {
        $this->expectException(FieldNotFoundException::class);
        $this->expectExceptionMessage('Looked for: "A::stock()", "A::hasStock()", "A::$stock"');

        throw FieldNotFoundException::missingField('A', 'stock', new FieldAccessorPrefixes(getters: ['has']));
    }

    public function testASourceFieldPrefersTheGetterToThePublicProperty(): void
    {
        $field = $this->getFieldsBuilder()->getFields(
            new #[Type(class: PropertyWithGetter::class), SourceField(name: 'label')] class {
            },
        )['label'];

        $this->assertSame('String!', $field->getType()->toString());
        $this->assertSame('From the getter', $field->description);
        $this->assertSame('getter', ($field->resolveFn)(new PropertyWithGetter(), [], null, $this->createMock(ResolveInfo::class)));
    }

    public function testSourceFieldsOfTheParentComeAfterThoseOfTheClass(): void
    {
        $this->assertSame(['field', 'foo', 'bar', 'baz'], array_keys($this->getFieldsBuilder()->getFields(new AttributesTestType())));
    }

    public function testAMethodAndAPropertyOfOneNameKeepTheirOwnAttributes(): void
    {
        $fields = $this->getFieldsBuilder()->getSelfFields(MethodNamedAsAProperty::class);

        $this->assertSame(['fromProperty', 'fromMethod'], array_keys($fields));
        $resolveInfo = $this->createStub(ResolveInfo::class);
        $this->assertSame('text', ($fields['fromProperty']->resolveFn)(new MethodNamedAsAProperty(), [], null, $resolveInfo));

        $this->expectException(MissingAuthorizationException::class);
        ($fields['fromMethod']->resolveFn)(new MethodNamedAsAProperty(), [], null, $resolveInfo);
    }

    public function testAttributesOfPackagesThatAreNotInstalledAreSkipped(): void
    {
        $fields = $this->getFieldsBuilder()->getSelfFields(NotInstalledAttributes::class);

        $this->assertSame(['text', 'length'], array_keys($fields));
        $this->assertSame('ID!', $fields['length']->getArg('of')?->getType()->toString());
    }
}

#[Attribute(Attribute::TARGET_CLASS)]
class OtherSourceField extends AbstractSourceField
{
    public function shouldFetchFromMagicProperty(): bool
    {
        return false;
    }
}

#[Attribute(Attribute::TARGET_PARAMETER)]
class ForParameter
{
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
class ForMethodAndParameter
{
}

class ForParameterWithoutTargets extends ForParameter
{
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
class NamesItsParameter
{
    public function __construct(private readonly string $for = '')
    {
    }

    public function getTarget(): string
    {
        return $this->for;
    }
}

class NamesItsParameterByItsParent extends NamesItsParameter
{
}

#[Attribute]
class NamesItsParameterForEveryTarget
{
    public function getTarget(): string
    {
        return 'email';
    }
}

#[Attribute(Attribute::TARGET_METHOD)]
class WithTargetOnlyForMethods
{
    public function getTarget(): string
    {
        return 'email';
    }
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
class WithTargetOfAnotherType
{
    public function getTarget(): object|null
    {
        return null;
    }
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
class WithTargetOfAnArgument
{
    public function getTarget(string $locale): string
    {
        return $locale;
    }
}

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER)]
class WithPrivateTarget
{
    private function getTarget(): string
    {
        return 'email';
    }
}

class ParameterAttributesOnMethods
{
    #[Autowire]
    public function autowire(string $email = ''): void
    {
    }

    #[HideParameter]
    public function hideParameter(string $email = ''): void
    {
    }

    #[InjectUser]
    public function injectUser(string $email = ''): void
    {
    }

    #[Prefetch('load')]
    public function prefetch(string $email = ''): void
    {
    }

    #[UseInputType('ID')]
    public function useInputType(string $email = ''): void
    {
    }

    #[ForParameter]
    public function ofAnotherPackage(string $email = ''): void
    {
    }

    #[ForParameterWithoutTargets]
    public function withoutTargets(string $email = ''): void
    {
    }

    #[ForMethodAndParameter]
    public function forBothOnMethod(string $email = ''): void
    {
    }

    #[NamesItsParameter(for: 'email')]
    public function namesItsParameter(string $email = ''): void
    {
    }

    #[NamesItsParameterByItsParent(for: 'email')]
    public function namesItsParameterByItsParent(string $email = ''): void
    {
    }

    #[NamesItsParameter(for: 'CAN_READ')]
    public function namesNoParameter(string $email = ''): void
    {
    }

    #[NamesItsParameterForEveryTarget]
    public function namesItsParameterForEveryTarget(string $email = ''): void
    {
    }

    public function namesItsParameterOnTheParameter(#[NamesItsParameter] string $email = ''): void
    {
    }

    #[WithTargetOnlyForMethods]
    public function withTargetOnlyForMethods(string $email = ''): void
    {
    }

    #[WithTargetOfAnotherType]
    public function withTargetOfAnotherType(string $email = ''): void
    {
    }

    #[WithTargetOfAnArgument]
    public function withTargetOfAnArgument(string $email = ''): void
    {
    }

    #[WithPrivateTarget]
    public function withPrivateTarget(string $email = ''): void
    {
    }
}

class MethodNamedAsAProperty
{
    #[Field(name: 'fromProperty')]
    public string $text = 'text';

    #[Field(name: 'fromMethod')]
    #[Logged]
    public function text(): string
    {
        return 'text';
    }
}

#[NotInstalled]
#[Type]
class NotInstalledAttributes
{
    #[NotInstalled]
    #[Field]
    public string $text = '';

    #[NotInstalled]
    #[Field]
    public function getLength(#[NotInstalled] #[UseInputType(inputType: 'ID!')] string $of): int
    {
        return 0;
    }
}

class PropertyAndMethodOfOneName
{
    #[Field]
    public string $title = '';

    #[Field]
    public function getTitle(): string
    {
        return $this->title;
    }

    #[Field]
    public function setTitle(string $title): void
    {
        $this->title = $title;
    }
}

class MethodWithOneNameTwice
{
    #[Field]
    #[Field(name: 'title')]
    public function getTitle(): string
    {
        return '';
    }
}

class PropertyWithOneNameTwice
{
    #[Field(description: 'First')]
    #[Field(description: 'Second')]
    public string $title = '';
}

class ControllerWithOneNameTwice
{
    #[Query(name: 'status')]
    public function oldStatus(): string
    {
        return 'old';
    }

    #[Query]
    public function status(): string
    {
        return 'new';
    }
}

class ParentWithPrivateProperty
{
    #[Field]
    private string $title;

    #[Field]
    private string $secret;
}

class ChildOfPrivateProperty extends ParentWithPrivateProperty
{
    #[Field]
    public int $title;
}

class PropertyWithGetter
{
    /** From the property */
    public int $label = 3;

    /** From the getter */
    public function getLabel(): string
    {
        return 'getter';
    }
}

class SourceWithParameters
{
    public function getText(int $length = 3, string $mark = '!'): string
    {
        return $mark;
    }
}

class SourceWithHiddenMembers
{
    public static int $rate = 1;
    protected int $discount = 1;
    public string $note = 'public';

    private function total(): int
    {
        return 10;
    }

    protected function getTax(): int
    {
        return 1;
    }

    private function fee(): int
    {
        return 10;
    }

    public function getFee(): int
    {
        return 1;
    }

    private function note(): string
    {
        return 'private';
    }

    /** @param array<mixed> $arguments */
    public function __call(string $name, array $arguments): mixed
    {
        return $this->$name();
    }
}
