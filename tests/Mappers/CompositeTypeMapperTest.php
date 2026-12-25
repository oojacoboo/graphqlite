<?php

namespace TheCodingMachine\GraphQLite\Tests\Mappers;

use GraphQL\Type\Definition\NamedType;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\MockObject;
use Porpaginas\Arrays\ArrayResult;
use RuntimeException;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\ClassFinderTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\CompositeTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\PorpaginasTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\TypeExtenderInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\MockResolvableInputObjectType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject2;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestSelfType;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use TheCodingMachine\GraphQLite\Types\MutableInterface;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;

use function count;
use function get_debug_type;
use function is_a;

class CompositeTypeMapperTest extends AbstractQueryProvider
{
    use CollectsDeprecations;

    /**
     * @var CompositeTypeMapper
     */
    protected $composite;

    public function setUp(): void
    {
        $typeMapper1 = new class() implements TypeMapperInterface {
            public function mapClassToType(string $className, ?OutputType $subType): \TheCodingMachine\GraphQLite\Types\MutableInterface
            {
                if ($className === TestObject::class) {
                    return new MutableObjectType([
                        'name'    => 'TestObject',
                        'fields'  => [
                            'test'   => Type::string(),
                        ],
                    ]);
                } else {
                    throw CannotMapTypeException::createForType(TestObject::class);
                }
            }

            public function mapClassToInputType(string $className): ResolvableMutableInputInterface
            {
                if ($className === TestObject::class) {
                    return new MockResolvableInputObjectType([
                        'name'    => 'TestObject',
                        'fields'  => [
                            'test'   => Type::string(),
                        ],
                    ]);
                } else {
                    throw CannotMapTypeException::createForType(TestObject::class);
                }
            }

            public function canMapClassToType(string $className): bool
            {
                return $className === TestObject::class;
            }

            public function canMapClassToInputType(string $className): bool
            {
                return $className === TestObject::class;
            }

            /**
             * Returns the list of classes that have matching input GraphQL types.
             *
             * @return string[]
             */
            public function getSupportedClasses(): array
            {
                return [TestObject::class];
            }

            /**
             * Returns a GraphQL type by name (can be either an input or output type)
             *
             * @param string $typeName The name of the GraphQL type
             * @return NamedType&Type&((ResolvableMutableInputInterface&InputObjectType)|MutableObjectType)
             */
            public function mapNameToType(string $typeName): Type&NamedType
            {
                return match ($typeName) {
                    'TestObject' => new MutableObjectType([
                        'name' => 'TestObject',
                        'fields' => [
                            'test' => Type::string(),
                        ],
                    ]),
                    default => throw CannotMapTypeException::createForName($typeName),
                };
            }

            /**
             * Returns true if this type mapper can map the $typeName GraphQL name to a GraphQL type.
             *
             * @param string $typeName The name of the GraphQL type
             * @return bool
             */
            public function canMapNameToType(string $typeName): bool
            {
                return $typeName === 'TestObject';
            }

            public function canExtendTypeForClass(string $className, MutableInterface $type): bool
            {
                return false;
            }

            public function extendTypeForClass(string $className, MutableInterface $type): void
            {
                throw CannotMapTypeException::createForExtendType($className, $type);
            }

            public function canExtendTypeForName(string $typeName, MutableInterface $type): bool
            {
                return true;
            }

            public function extendTypeForName(string $typeName, MutableInterface $type): void
            {
                $type->addFields(function() {
                    return [
                        'test2' => Type::int()
                    ];
                });
                //throw CannotMapTypeException::createForExtendName($typeName, $type);
            }

            /**
             * Returns true if this type mapper can decorate an existing input type for the $typeName GraphQL input type
             *
             * @param string $typeName
             * @param ResolvableMutableInputInterface $type
             * @return bool
             */
            public function canDecorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): bool
            {
                return false;
            }

            /**
             * Decorates the existing GraphQL input type that is mapped to the $typeName GraphQL input type.
             *
             * @param string $typeName
             * @param ResolvableMutableInputInterface $type
             * @throws CannotMapTypeExceptionInterface
             */
            public function decorateInputTypeForName(string $typeName, ResolvableMutableInputInterface $type): void
            {
                throw CannotMapTypeException::createForDecorateName($typeName, $type);
            }
        };

        $this->composite = new CompositeTypeMapper();
        $this->composite->addTypeMapper($typeMapper1);
    }


    public function testComposite(): void
    {
        $this->assertTrue($this->composite->canMapClassToType(TestObject::class));
        $this->assertFalse($this->composite->canMapClassToType(\Exception::class));
        $this->assertTrue($this->composite->canMapClassToInputType(TestObject::class));
        $this->assertFalse($this->composite->canMapClassToInputType(\Exception::class));
        $this->assertInstanceOf(ObjectType::class, $this->composite->mapClassToType(TestObject::class, null));
        $this->assertInstanceOf(InputObjectType::class, $this->composite->mapClassToInputType(TestObject::class));
        $this->assertSame([TestObject::class], $this->composite->getSupportedClasses());
        $this->assertInstanceOf(ObjectType::class, $this->composite->mapNameToType('TestObject'));
        $this->assertTrue($this->composite->canMapNameToType('TestObject'));
        $this->assertFalse($this->composite->canMapNameToType('NotExists'));
        $this->assertFalse($this->composite->canDecorateInputTypeForName('Foo', new MockResolvableInputObjectType(['name' => 'foo',
            'fields' => [
            'arg' => Type::string()
        ]]
        )));


        $type = new MutableObjectType([
            'name'    => 'TestObject',
            'fields'  => [
                'test'   => Type::string(),
            ],
        ]);

        $this->assertFalse($this->composite->canExtendTypeForClass('foo', $type));
        $this->assertTrue($this->composite->canExtendTypeForName('foo', $type));


        $this->composite->extendTypeForName('foo', $type);

        $type->freeze();
        $this->assertCount(2, $type->getFields());
    }

    public function testException1(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->composite->mapClassToType(\Exception::class, null);
    }

    public function testException2(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->composite->mapClassToInputType(\Exception::class);
    }

    public function testException3(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->composite->mapNameToType('NotExists');
    }

    #[TestWith(['canExtendTypeForClass', 'extendTypeForClass'])]
    #[TestWith(['canExtendTypeForName', 'extendTypeForName'])]
    #[TestWith(['canDecorateInputTypeForName', 'decorateInputTypeForName'])]
    public function testExtendingWithoutTheInterfaceIsDeprecated(string $asks, string $extends): void
    {
        $type = $extends === 'decorateInputTypeForName'
            ? new MockResolvableInputObjectType(['name' => 'TestObjectInput', 'fields' => []])
            : new MutableObjectType(['name' => 'TestObject', 'fields' => []]);
        $extend = function (TypeMapperInterface&MockObject $typeMapper, bool $applies) use ($asks, $extends, $type): array {
            $typeMapper->method($asks)->willReturn($applies);
            $typeMapper->expects($applies ? $this->once() : $this->never())->method($extends);
            $composite = new CompositeTypeMapper();
            $composite->addTypeMapper($typeMapper);

            return $this->collectDeprecations(static fn () => $composite->{$extends}(TestObject::class, $type));
        };

        $typeMapper = $this->createMock(TypeMapperInterface::class);
        $this->assertSame(
            [
                $typeMapper::class . ' extends or decorates types without implementing ' . TypeExtenderInterface::class
                . '. GraphQLite 9 only asks mappers that do, and no longer calls canExtendTypeForClass(), canExtendTypeForName() '
                . 'or canDecorateInputTypeForName() first.',
            ],
            $extend($typeMapper, true),
        );
        // A mapper that never extends has nothing to change
        $this->assertSame([], $extend($this->createMock(TypeMapperInterface::class), false));

        $typeMapper = $this->createMock(ExtendingTypeMapperInterface::class);
        $this->assertSame([], $extend($typeMapper, true));
    }

    public function testTheMappersOfTheLibraryImplementTheInterface(): void
    {
        $this->assertInstanceOf(TypeExtenderInterface::class, new CompositeTypeMapper());
        $this->assertTrue(is_a(ClassFinderTypeMapper::class, TypeExtenderInterface::class, true));
    }

    /** @param list<string> $supportedClasses */
    private function mapperForEveryClass(array $supportedClasses): TypeMapperInterface
    {
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('canMapClassToType')->willReturn(true);
        $typeMapper->method('mapClassToType')->willReturn($this->getTestObjectType());
        $typeMapper->method('getSupportedClasses')->willReturn($supportedClasses);

        return $typeMapper;
    }

    public function testOnlyTheFirstClassThatAMapperDoesNotListIsReported(): void
    {
        $typeMapper = $this->mapperForEveryClass([TestObject::class]);
        $composite = new CompositeTypeMapper();
        $composite->addTypeMapper($typeMapper);

        $this->assertSame(
            [
                get_debug_type($typeMapper) . ' maps ' . TestObject2::class . ' but does not list it in getSupportedClasses(). '
                . 'GraphQLite 9 only asks a type mapper about the classes it lists. List it, or map it with a root type mapper '
                . '(SchemaFactory::addRootTypeMapperFactory()).',
            ],
            $this->collectDeprecations(static function () use ($composite): void {
                $composite->mapClassToType(TestObject::class, null);
                $composite->mapClassToType(TestObject2::class, null);
                $composite->mapClassToType(TestSelfType::class, null);
            }),
        );
    }

    public function testAClassWithTheTypeOfItsListedParentRaisesNothing(): void
    {
        $typeMapper = $this->mapperForEveryClass([TestObject::class]);
        $composite = new CompositeTypeMapper();
        $composite->addTypeMapper($typeMapper);
        $child = new class ('test') extends TestObject {
        };

        $this->assertSame([], $this->collectDeprecations(static fn () => $composite->mapClassToType($child::class, null)));
        // A class that is missing from the list is still reported afterwards
        $this->assertCount(1, $this->collectDeprecations(static fn () => $composite->mapClassToType(TestObject2::class, null)));
    }

    public function testAListIsReadOnceForTheSubclassesOfAListedClass(): void
    {
        $typeMapper = $this->createMock(TypeMapperInterface::class);
        $typeMapper->method('canMapClassToType')->willReturn(true);
        $typeMapper->method('mapClassToType')->willReturn($this->getTestObjectType());
        $typeMapper->expects($this->once())->method('getSupportedClasses')->willReturn([TestObject::class]);
        $composite = new CompositeTypeMapper();
        $composite->addTypeMapper($typeMapper);
        $first = new class ('test') extends TestObject {
        };
        $second = new class ('test') extends TestObject {
        };

        $this->assertSame([], $this->collectDeprecations(static function () use ($composite, $first, $second): void {
            foreach ([$first::class, $second::class, TestObject::class] as $className) {
                $composite->mapClassToType($className, null);
            }
        }));
    }

    /** Asking for the type of the listed class again would never end while that type is being built */
    public function testTheTypeOfAListedClassIsNotAskedForAgain(): void
    {
        $child = new class ('test') extends TestObject {
        };
        $composite = new CompositeTypeMapper();
        $asked = [];
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('canMapClassToType')->willReturn(true);
        $typeMapper->method('getSupportedClasses')->willReturn([TestObject::class]);
        $typeMapper->method('mapClassToType')->willReturnCallback(static function (string $className) use ($child, $composite, &$asked): MutableObjectType {
            $asked[] = $className;
            if (count($asked) > 2) {
                throw new RuntimeException('Asked again');
            }

            return $className === TestObject::class
                ? new MutableObjectType(['name' => 'Parent', 'fields' => ['child' => $composite->mapClassToType($child::class, null)]])
                : new MutableObjectType(['name' => 'Child', 'fields' => []]);
        });
        $composite->addTypeMapper($typeMapper);

        $this->assertSame([], $this->collectDeprecations(static fn () => $composite->mapClassToType(TestObject::class, null)));
        $this->assertSame([TestObject::class, $child::class], $asked);
    }

    public function testAClassThatDoesNotExistIsMapped(): void
    {
        $composite = new CompositeTypeMapper();
        $composite->addTypeMapper($this->mapperForEveryClass([TestObject::class]));

        // Listing it would fail, so there is no notice
        $this->assertSame([], $this->collectDeprecations(function () use ($composite): void {
            $this->assertSame('TestObject', $composite->mapClassToType('Not\Existing', null)->name);
        }));
    }

    public function testMappersThatListTheirClassesRaiseNothing(): void
    {
        $this->assertSame([], $this->collectDeprecations(function (): void {
            $composite = new CompositeTypeMapper();
            $composite->addTypeMapper(new StaticTypeMapper([TestObject::class => $this->getTestObjectType()]));
            // GraphQLite 9 changes this one itself, also inside another composite
            $nested = new CompositeTypeMapper();
            $nested->addTypeMapper(new PorpaginasTypeMapper($this->getTypeMapper()));
            $composite->addTypeMapper($nested);

            $composite->mapClassToType(TestObject::class, null);
            $this->assertSame(
                'PorpaginasResult_TestObject',
                $composite->mapClassToType(ArrayResult::class, $this->getTestObjectType())->name,
            );

            // A list that grows between two calls
            $typeMapper = $this->createStub(TypeMapperInterface::class);
            $typeMapper->method('canMapClassToType')->willReturn(true);
            $typeMapper->method('mapClassToType')->willReturn($this->getTestObjectType());
            $typeMapper->method('getSupportedClasses')->willReturn([TestObject2::class], [TestObject2::class, TestSelfType::class]);
            $composite->addTypeMapper($typeMapper);
            $composite->mapClassToType(TestObject2::class, null);
            $composite->mapClassToType(TestSelfType::class, null);
        }));
    }
}

interface ExtendingTypeMapperInterface extends TypeMapperInterface, TypeExtenderInterface
{
}
