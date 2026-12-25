<?php

namespace TheCodingMachine\GraphQLite\Tests\Mappers;

use GraphQL\Error\DebugFlag;
use GraphQL\Error\InvariantViolation;
use GraphQL\GraphQL;
use GraphQL\Language\AST\InterfaceTypeDefinitionNode;
use GraphQL\Language\AST\InterfaceTypeExtensionNode;
use GraphQL\Language\AST\ObjectTypeDefinitionNode;
use GraphQL\Language\AST\ObjectTypeExtensionNode;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\StringType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Schema;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\MockResolvableInputObjectType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\StaticTypeMapper\Types\TestLegacyObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject2;
use TheCodingMachine\GraphQLite\Tests\Loggers\ExceptionLogger;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\NoFieldsException;

use function array_keys;

class StaticTypeMapperTest extends AbstractQueryProvider
{
    /**
     * @var StaticTypeMapper
     */
    private $typeMapper;

    public function setUp(): void
    {
        $this->typeMapper = new StaticTypeMapper(
            types: [
                TestObject::class => new MutableObjectType([
                    'name'    => 'TestObject',
                    'fields'  => [
                        'test'   => Type::string(),
                    ],
                ]),
                TestObject2::class => new ObjectType([
                    'name'    => 'TestObject2',
                    'fields'  => [
                        'test'   => Type::string(),
                    ],
                ])
            ],
            inputTypes: [
                TestObject::class => new MockResolvableInputObjectType([
                    'name'    => 'TestInputObject',
                    'fields'  => [
                        'test'   => Type::string(),
                    ],
                ])
            ],
            notMappedTypes: [
                new ObjectType([
                    'name' => 'TestNotMappedObject',
                    'fields'  => [
                        'test'   => Type::string(),
                    ]
                ])
            ]
        );
    }

    public function testStaticTypeMapper(): void
    {
        $this->assertTrue($this->typeMapper->canMapClassToType(TestObject::class));
        $this->assertFalse($this->typeMapper->canMapClassToType(\Exception::class));
        $this->assertTrue($this->typeMapper->canMapClassToInputType(TestObject::class));
        $this->assertFalse($this->typeMapper->canMapClassToInputType(\Exception::class));
        $this->assertInstanceOf(ObjectType::class, $this->typeMapper->mapClassToType(TestObject::class, null));
        $this->assertInstanceOf(InputObjectType::class, $this->typeMapper->mapClassToInputType(TestObject::class));
        $this->assertSame([TestObject::class, TestObject2::class], $this->typeMapper->getSupportedClasses());
        $this->assertSame('TestObject', $this->typeMapper->mapNameToType('TestObject')->name);
        $this->assertSame('TestInputObject', $this->typeMapper->mapNameToType('TestInputObject')->name);
        $this->assertSame('TestNotMappedObject', $this->typeMapper->mapNameToType('TestNotMappedObject')->name);
        $this->assertTrue($this->typeMapper->canMapNameToType('TestObject'));
        $this->assertTrue($this->typeMapper->canMapNameToType('TestInputObject'));
        $this->assertTrue($this->typeMapper->canMapNameToType('TestNotMappedObject'));
        $this->assertFalse($this->typeMapper->canMapNameToType('NotExists'));
        $this->assertFalse($this->typeMapper->canDecorateInputTypeForName('TestInputObject', new MockResolvableInputObjectType(['name'=>'foo'])));
    }

    public function testException1(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->typeMapper->mapClassToType(\Exception::class, null);
    }

    public function testException2(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->typeMapper->mapClassToInputType(\Exception::class);
    }

    public function testException3(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->typeMapper->mapNameToType('notExists');
    }

    public function testException4(): void
    {
        $type = new MutableObjectType(['name'=>'foo']);

        $this->expectException(CannotMapTypeExceptionInterface::class);
        $this->typeMapper->extendTypeForClass('foo', $type);
    }

    public function testException5(): void
    {
        $type = new MutableObjectType(['name'=>'foo']);

        $this->expectException(CannotMapTypeExceptionInterface::class);
        $this->typeMapper->extendTypeForName('foo', $type);
    }

    public function testException6(): void
    {
        $type = new MockResolvableInputObjectType(['name'=>'foo']);

        $this->expectException(CannotMapTypeExceptionInterface::class);
        $this->typeMapper->decorateInputTypeForName('foo', $type);
    }

    public function testUnsupportedSubtypes(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->typeMapper->mapClassToType(TestObject::class, new StringType());
    }

    public function testEndToEnd(): void
    {
        $arrayAdapter = new ArrayAdapter();
        $arrayAdapter->setLogger(new ExceptionLogger());
        $schemaFactory = new SchemaFactory(new Psr16Cache($arrayAdapter), new BasicAutoWiringContainer(new EmptyContainer()));
        $schemaFactory->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\StaticTypeMapper\\Controllers');

        // Let's register a type that maps by default to the "MyClass" PHP class
        $staticTypeMapper = new StaticTypeMapper(
            types: [
                TestLegacyObject::class => new ObjectType([
                    'name' => 'TestLegacyObject',
                    'fields' => [
                        'foo' => [
                            'type' =>Type::int(),
                            'resolve' => function(TestLegacyObject $source) {
                                return $source->getFoo();
                            }
                        ]
                    ]
                ]),
            ],
            notMappedTypes: [
                new InterfaceType(['name' => 'FooInterface'])
            ]
        );

        // Register the static type mapper in your application using the SchemaFactory instance
        $schemaFactory->addTypeMapper($staticTypeMapper);

        $schema = $schemaFactory->createSchema();

        $schema->validate();

        $queryString = '
        query {
            legacyObject {
                foo
            }
        }
        ';

        $result = GraphQL::executeQuery(
            $schema,
            $queryString
        );

        $this->assertSame([
            'legacyObject' => [
                'foo' => 42
            ]
        ], $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS)['data']);
    }

    /** Returns the type the schema gets for a hand-built one */
    private function mapHandBuilt(ObjectType|InterfaceType $type): MutableObjectType|MutableInterfaceType
    {
        return (new StaticTypeMapper([TestObject::class => $type]))->mapClassToType(TestObject::class, null);
    }

    public function testHandBuiltObjectTypeKeepsItsConfig(): void
    {
        $interface = new InterfaceType(['name' => 'Named', 'fields' => ['name' => Type::string()]]);
        $isTypeOf = static fn (mixed $value): bool => $value === 'mine';
        $resolveField = static fn (): string => 'resolved';
        $handBuilt = new ObjectType([
            'name' => 'Product',
            'description' => 'Something to sell',
            'fields' => ['name' => Type::string()],
            'interfaces' => static fn (): array => [$interface],
            'isTypeOf' => $isTypeOf,
            'resolveField' => $resolveField,
        ]);

        $type = $this->mapHandBuilt($handBuilt);
        $type->freeze();
        $type->assertValid();

        $this->assertInstanceOf(MutableObjectType::class, $type);
        $this->assertSame(TestObject::class, $type->getMappedClassName());
        $this->assertSame('Product', $type->toString());
        $this->assertSame('Something to sell', $type->description());
        $this->assertSame($handBuilt->getField('name'), $type->getField('name'));
        $this->assertSame([$interface], $type->getInterfaces());
        $this->assertTrue($type->implementsInterface($interface));
        $this->assertFalse($type->implementsInterface(new InterfaceType(['name' => 'Other', 'fields' => []])));
        $this->assertTrue($type->isTypeOf('mine', null, $this->createStub(ResolveInfo::class)));
        $this->assertFalse($type->isTypeOf('other', null, $this->createStub(ResolveInfo::class)));
        $this->assertSame($resolveField, $type->resolveFieldFn);
    }

    public function testHandBuiltObjectTypeWithoutIsTypeOfDoesNotAnswer(): void
    {
        $type = $this->mapHandBuilt(new ObjectType(['name' => 'Product', 'fields' => ['name' => Type::string()]]));

        $this->assertNull($type->isTypeOf('anything', null, $this->createStub(ResolveInfo::class)));
    }

    public function testHandBuiltInterfaceTypeKeepsItsConfig(): void
    {
        $parent = new InterfaceType(['name' => 'Named', 'fields' => ['name' => Type::string()]]);
        $type = $this->mapHandBuilt(new InterfaceType([
            'name' => 'Product',
            'description' => 'Something to sell',
            'fields' => ['name' => Type::string()],
            'interfaces' => [$parent],
            'resolveType' => static fn (): string => 'Book',
        ]));
        $type->freeze();
        $type->assertValid();

        $this->assertInstanceOf(MutableInterfaceType::class, $type);
        $this->assertSame('Something to sell', $type->description());
        $this->assertSame([$parent], $type->getInterfaces());
        $this->assertSame('Book', $type->resolveType('anything', null, $this->createStub(ResolveInfo::class)));
    }

    public function testOverridesOfAHandBuiltTypeAreAsked(): void
    {
        $interface = new InterfaceType(['name' => 'Named', 'fields' => ['name' => Type::string()]]);
        $handBuilt = new class ($interface) extends ObjectType {
            public function __construct(private readonly InterfaceType $interface)
            {
                parent::__construct(['name' => 'Product', 'fields' => ['name' => Type::string()]]);
            }

            /** @return array<string, FieldDefinition> */
            public function getFields(): array
            {
                return [...parent::getFields(), 'price' => new FieldDefinition(['name' => 'price', 'type' => Type::int()])];
            }

            /** @return array<int, InterfaceType> */
            public function getInterfaces(): array
            {
                return [$this->interface];
            }

            public function isTypeOf($objectValue, $context, ResolveInfo $info): bool
            {
                return $objectValue === 'mine';
            }
        };

        $type = $this->mapHandBuilt($handBuilt);
        $type->freeze();

        $this->assertSame(['name', 'price'], array_keys($type->getFields()));
        $this->assertSame([$interface], $type->getInterfaces());
        $this->assertTrue($type->isTypeOf('mine', null, $this->createStub(ResolveInfo::class)));
        $this->assertFalse($type->isTypeOf('other', null, $this->createStub(ResolveInfo::class)));
    }

    public function testHandBuiltTypeKeepsNodesSetAfterConstruction(): void
    {
        $object = new ObjectType(['name' => 'Product', 'fields' => ['name' => Type::string()]]);
        $object->astNode = new ObjectTypeDefinitionNode([]);
        $object->extensionASTNodes = [new ObjectTypeExtensionNode([])];
        $interface = new InterfaceType(['name' => 'Product', 'fields' => ['name' => Type::string()]]);
        $interface->astNode = new InterfaceTypeDefinitionNode([]);
        $interface->extensionASTNodes = [new InterfaceTypeExtensionNode([])];

        foreach ([$object, $interface] as $handBuilt) {
            $type = $this->mapHandBuilt($handBuilt);

            $this->assertSame($handBuilt->astNode, $type->astNode);
            $this->assertSame($handBuilt->extensionASTNodes, $type->extensionASTNodes);
        }
    }

    public function testArgsMapperOfAHandBuiltTypeIsCalled(): void
    {
        $type = $this->mapHandBuilt(new ObjectType([
            'name' => 'Query',
            'fields' => [
                'greeting' => [
                    'type' => Type::string(),
                    'args' => ['name' => Type::string()],
                    'resolve' => static fn (mixed $source, object $args): string => 'Hello ' . $args->name,
                ],
            ],
            'argsMapper' => static fn (array $args): object => (object) $args,
        ]));
        $type->freeze();

        $result = GraphQL::executeQuery(new Schema(['query' => $type]), '{ greeting(name: "Kate") }');

        $this->assertSame(['data' => ['greeting' => 'Hello Kate']], $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS));
    }

    public function testHandBuiltTypeWithOnlyInvisibleFields(): void
    {
        $type = $this->mapHandBuilt(new ObjectType([
            'name' => 'Product',
            'fields' => ['secret' => ['type' => Type::string(), 'visible' => static fn (): bool => false]],
        ]));
        $type->freeze();

        $this->assertSame(['secret'], array_keys($type->getFields()));
        $this->assertSame([], $type->getVisibleFields());
    }

    public function testHandBuiltTypeWithoutFields(): void
    {
        $type = $this->mapHandBuilt(new ObjectType(['name' => 'Product', 'fields' => []]));
        $type->freeze();

        $this->expectException(NoFieldsException::class);
        $this->expectExceptionMessage('The GraphQL object type "Product" has no fields defined.');
        $type->getFields();
    }

    public function testFieldsAddedToAHandBuiltType(): void
    {
        $type = $this->mapHandBuilt(new ObjectType(['name' => 'Product', 'fields' => ['name' => Type::string(), 'price' => Type::string()]]));
        $type->addFields(static fn () => ['stock' => ['type' => Type::int()], 'price' => ['type' => Type::int()]]);
        $type->addFields(static fn () => ['stock' => ['type' => Type::string()], 'color' => ['type' => Type::string()]]);
        $type->freeze();

        $this->assertSame(['name', 'price', 'stock', 'color'], array_keys($type->getFields()));
        // The first of two added fields wins, and an added field replaces the type's own
        $this->assertSame(Type::int(), $type->getField('stock')->getType());
        $this->assertSame(Type::int(), $type->getField('price')->getType());

        $this->assertSame($type->getFields()['color'], $type->findField('color'));
        $this->assertTrue($type->hasField('color'));
        $this->assertTrue($type->hasField('name'));
        $this->assertFalse($type->hasField('size'));
        $this->assertNull($type->findField('size'));
        $this->assertSame(['name', 'price', 'stock', 'color'], $type->getFieldNames());

        $this->expectException(InvariantViolation::class);
        $this->expectExceptionMessage('Field "size" is not defined for type "Product"');
        $type->getField('size');
    }
}
