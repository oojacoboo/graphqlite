<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Mappers;

use ArrayObject;
use Countable;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\ClassFinderTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\CompositeTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Contact;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Filter;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\ContactFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassA;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassB;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassC;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\MockResolvableInputObjectType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\TestTypeExtender;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\TypeRegistry;
use TheCodingMachine\GraphQLite\Types\InterfaceFromObjectType;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputObjectType;

use function array_keys;

class RecursiveTypeMapperTest extends AbstractQueryProvider
{
    public function testMapClassToType(): void
    {
        $objectType = new MutableObjectType(['name' => 'Foobar']);

        $typeMapper = new StaticTypeMapper(
            types: [ClassB::class => $objectType],
        );

        $recursiveTypeMapper = new RecursiveTypeMapper(
            $typeMapper,
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            $this->getTypeRegistry(),
            $this->getAnnotationReader(),
        );

        $this->assertNull($typeMapper->mapClassToType(ClassC::class));
        $this->assertSame(ClassB::class, $recursiveTypeMapper->findClosestMatchingParent(ClassC::class));
        $this->assertSame($objectType, $recursiveTypeMapper->mapClassToType(ClassC::class));

        $this->assertNull($recursiveTypeMapper->findClosestMatchingParent(ClassA::class));
        $this->expectException(CannotMapTypeException::class);
        $recursiveTypeMapper->mapClassToType(ClassA::class);
    }

    public function testMapNameToType(): void
    {
        $objectType = new MutableObjectType(['name' => 'Foobar']);

        $typeMapper = new StaticTypeMapper(
            types: [ClassB::class => $objectType],
        );

        $recursiveTypeMapper = new RecursiveTypeMapper(
            $typeMapper,
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            $this->getTypeRegistry(),
            $this->getAnnotationReader(),
        );

        $this->assertSame($objectType, $recursiveTypeMapper->mapNameToType('Foobar'));
    }

    public function testMapNameToType2(): void
    {
        $recursiveMapper = $this->getTypeMapper();

        $this->assertSame('ClassA', $recursiveMapper->mapNameToType('ClassA')->name);
        $this->assertSame('ClassAInterface', $recursiveMapper->mapNameToType('ClassAInterface')->name);

        $this->expectException(TypeNotFoundException::class);
        $recursiveMapper->mapNameToType('NotExists');
    }

    public function testMapClassToInputType(): void
    {
        $inputObjectType = new InputObjectType(['name' => 'Foobar']);

        $typeMapper = new StaticTypeMapper(
            inputTypes: [ClassB::class => $inputObjectType],
        );

        $recursiveTypeMapper = new RecursiveTypeMapper(
            $typeMapper,
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            $this->getTypeRegistry(),
            $this->getAnnotationReader(),
        );

        $this->expectException(CannotMapTypeException::class);
        $recursiveTypeMapper->mapClassToInputType(ClassC::class);
    }

    private FactoryContext|null $interfacesContext = null;

    protected function getFactoryContext(): FactoryContext
    {
        return $this->interfacesContext ??= $this->createFactoryContext(namespaces: ['TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\Types']);
    }

    public function testMapClassToInterfaceOrType(): void
    {
        $recursiveMapper = $this->getTypeMapper();

        $type = $recursiveMapper->mapClassToInterfaceOrType(ClassA::class);
        $this->assertInstanceOf(InterfaceType::class, $type);
        $this->assertSame('ClassAInterface', $type->name);

        $classAObjectType = $recursiveMapper->mapClassToType(ClassA::class);
        $this->assertInstanceOf(ObjectType::class, $classAObjectType);
        $this->assertCount(1, $classAObjectType->getInterfaces());

        $type = $recursiveMapper->mapClassToInterfaceOrType(ClassC::class);
        $this->assertInstanceOf(ObjectType::class, $type);
        $this->assertSame('ClassB', $type->name);

        $interfaces = $recursiveMapper->findInterfaces(ClassC::class);
        $this->assertCount(1, $interfaces);
        $this->assertSame('ClassAInterface', $interfaces[0]->name);

        $classBObjectType = $recursiveMapper->mapClassToType(ClassC::class);
        $this->assertInstanceOf(ObjectType::class, $classBObjectType);
        $this->assertCount(1, $classBObjectType->getInterfaces());

        $this->expectException(CannotMapTypeException::class);
        $recursiveMapper->mapClassToInterfaceOrType('Not exists');
    }

    public function testGetOutputTypes(): void
    {
        $recursiveMapper = $this->getTypeMapper();

        $outputTypes = $recursiveMapper->getOutputTypes();
        $this->assertArrayHasKey('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Interfaces\\ClassA', $outputTypes);
        $this->assertArrayHasKey('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Interfaces\\ClassB', $outputTypes);
        $this->assertArrayNotHasKey('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Interfaces\\ClassC', $outputTypes);
    }

    public function testDuplicateDetection(): void
    {
        $objectType = new MutableObjectType(['name' => 'Foobar']);

        $typeMapper1 = new StaticTypeMapper(
            types: [ClassB::class => $objectType],
        );

        $typeMapper2 = new StaticTypeMapper(
            types: [ClassA::class => $objectType],
        );

        $compositeTypeMapper = new CompositeTypeMapper();
        $compositeTypeMapper->addTypeMapper($typeMapper1);
        $compositeTypeMapper->addTypeMapper($typeMapper2);

        $recursiveTypeMapper = new RecursiveTypeMapper(
            $compositeTypeMapper,
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            $this->getTypeRegistry(),
            $this->getAnnotationReader(),
        );

        $this->expectException(DuplicateMappingException::class);
        $this->expectExceptionMessage("The type 'Foobar' is created by 2 different classes: 'TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassB' and 'TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassA'");
        $recursiveTypeMapper->getOutputTypes();
    }

    /**
     * Tests that the RecursiveTypeMapper behaves correctly if there are no types to map.
     *
     * @see \GraphQL\Server\Helper::promiseToExecuteOperation()
     */
    public function testMapNoTypes(): void
    {
        $recursiveTypeMapper = new RecursiveTypeMapper(
            new CompositeTypeMapper(),
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            $this->getTypeRegistry(),
            $this->getAnnotationReader(),
        );

        $this->expectException(TypeNotFoundException::class);
        $recursiveTypeMapper->mapNameToType('Foo');
    }

    /** @param list<class-string> $supportedClasses */
    private function mapperForEveryClass(array $supportedClasses): TypeMapperInterface
    {
        $types = [];
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('getSupportedClasses')->willReturn($supportedClasses);
        $typeMapper->method('mapClassToType')->willReturnCallback(static function (string $className) use (&$types): MutableObjectType {
            return $types[$className] ??= new MutableObjectType(['name' => (new ReflectionClass($className))->getShortName()]);
        });

        return $typeMapper;
    }

    private function createRecursiveTypeMapper(TypeMapperInterface $typeMapper): RecursiveTypeMapper
    {
        return new RecursiveTypeMapper(
            $typeMapper,
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            new TypeRegistry(),
            new AnnotationReader(),
        );
    }

    public function testAClassThatIsNotListedGetsTheTypeOfItsClosestListedParent(): void
    {
        $recursiveTypeMapper = $this->createRecursiveTypeMapper($this->mapperForEveryClass([ClassA::class, ClassB::class]));

        $this->assertSame('ClassB', $recursiveTypeMapper->mapClassToType(ClassC::class)->name);
        $this->assertSame('ClassB', $recursiveTypeMapper->mapClassToType(ClassB::class)->name);
        $this->assertSame('ClassA', $recursiveTypeMapper->mapClassToType(ClassA::class)->name);
        $this->assertNull($recursiveTypeMapper->findClosestMatchingParent(TestObject::class));

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('cannot map class "' . TestObject::class . '" to a known GraphQL type.');
        $recursiveTypeMapper->mapClassToType(TestObject::class);
    }

    public function testAListedClassWithoutATypeIsRefused(): void
    {
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('getSupportedClasses')->willReturn([ClassA::class]);

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('cannot map class "' . ClassA::class . '" to a known GraphQL type.');
        $this->createRecursiveTypeMapper($typeMapper)->mapClassToType(ClassB::class);
    }

    /** A type mapper factory may ask for a class while the mappers after it are still missing */
    public function testClassesOfAMapperAddedLaterAreFound(): void
    {
        $compositeTypeMapper = new CompositeTypeMapper();
        $recursiveTypeMapper = $this->createRecursiveTypeMapper($compositeTypeMapper);
        $compositeTypeMapper->addTypeMapper(new StaticTypeMapper([ClassA::class => new MutableObjectType(['name' => 'ClassA'])]));
        $this->assertSame(ClassA::class, $recursiveTypeMapper->findClosestMatchingParent(ClassB::class));

        $compositeTypeMapper->addTypeMapper(new StaticTypeMapper([ClassB::class => new MutableObjectType(['name' => 'ClassB'])]));

        $this->assertSame(ClassB::class, $recursiveTypeMapper->findClosestMatchingParent(ClassB::class));
    }

    #[TestWith(['mapClassToInputType', Filter::class])]
    #[TestWith(['mapNameToType', 'FilterInput'])]
    public function testAnInputTypeIsDecoratedByClassAndByName(string $method, string $argument): void
    {
        $recursiveTypeMapper = $this->createFactoryContext(namespaces: ['TheCodingMachine\GraphQLite\Tests\Fixtures\Integration'])->recursiveTypeMapper;

        $type = $recursiveTypeMapper->{$method}($argument);

        $this->assertInstanceOf(ResolvableMutableInputObjectType::class, $type);
        $this->assertSame(['values', 'moreValues', 'evenMoreValues', 'innerFilter'], array_keys($type->getFields()));
    }

    public function testMapNameToTypeDecorators(): void
    {
        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Integration'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $this->getRegistry(), new \TheCodingMachine\GraphQLite\AnnotationReader(), new NamingStrategy(), $this->getTypeMapper(), $this->getClassFinderComputedCache());

        $recursiveTypeMapper = new RecursiveTypeMapper(
            $mapper,
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            $this->getTypeRegistry(),
            $this->getAnnotationReader(),
        );

        $type = $recursiveTypeMapper->mapNameToType('FilterInput');
        $this->assertInstanceOf(ResolvableMutableInputObjectType::class, $type);
    }

    /** @param array{string, string} $first What registers the type, so that the second call finds another instance */
    #[TestWith([['mapNameToType', 'ClassA'], ['mapClassToType', ClassA::class]])]
    #[TestWith([['mapNameToType', 'ClassAInput'], ['mapClassToInputType', ClassA::class]])]
    #[TestWith([['mapNameToType', 'Reentrant'], null])]
    public function testATypeMapperThatReturnsAnotherInstanceIsRefused(array $first, array|null $second): void
    {
        $isAskedAgain = false;
        $typeMapper = $this->createStub(TypeMapperInterface::class);
        $typeMapper->method('getSupportedClasses')->willReturn([ClassA::class]);
        $typeMapper->method('mapClassToType')->willReturnCallback(static fn (): MutableObjectType => new MutableObjectType(['name' => 'ClassA']));
        $typeMapper->method('mapClassToInputType')->willReturnCallback(static fn (): MockResolvableInputObjectType => new MockResolvableInputObjectType(['name' => 'ClassAInput']));
        $typeMapper->method('mapNameToType')->willReturnCallback(static function (string $name) use (&$recursiveTypeMapper, &$isAskedAgain): Type {
            if ($name === 'Reentrant' && ! $isAskedAgain) {
                $isAskedAgain = true;
                $recursiveTypeMapper->mapNameToType($name);
            }

            return $name === 'ClassAInput' ? new MockResolvableInputObjectType(['name' => $name]) : new MutableObjectType(['name' => $name]);
        });
        $recursiveTypeMapper = $this->createRecursiveTypeMapper($typeMapper);
        if ($second !== null) {
            $recursiveTypeMapper->{$first[0]}($first[1]);
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cached type in registry is not the type returned by type mapper.');
        [$method, $argument] = $second ?? $first;
        $recursiveTypeMapper->{$method}($argument);
    }

    public function testAHandBuiltInterfaceIsFoundByItsClassAndByItsName(): void
    {
        $create = fn (): RecursiveTypeMapper => $this->createRecursiveTypeMapper(new StaticTypeMapper([
            Countable::class => new InterfaceType(['name' => 'Countable', 'fields' => ['count' => Type::int()]]),
        ]));

        $byClass = $create();
        $interface = $byClass->mapClassToInterfaceOrType(Countable::class);
        $this->assertInstanceOf(MutableInterfaceType::class, $interface);
        $this->assertSame(['count'], $interface->getFieldNames());
        $this->assertSame($interface, $byClass->mapNameToType('Countable'));
        $this->assertSame($interface, $byClass->mapClassToType(Countable::class));
        $this->assertSame([$interface], $byClass->findInterfaces(ArrayObject::class));

        $byName = $create();
        $interface = $byName->mapNameToType('Countable');
        $this->assertInstanceOf(MutableInterfaceType::class, $interface);
        $this->assertSame(['count'], $interface->getFieldNames());
        $this->assertSame($interface, $byName->mapClassToInterfaceOrType(Countable::class));
    }

    /** The container makes the factory of the input type, which asks for that type */
    #[TestWith(['mapNameToType', 'ContactInput'])]
    #[TestWith(['mapClassToInputType', Contact::class])]
    public function testAFactoryServiceMayAskForItsOwnInputType(string $method, string $argument): void
    {
        $container = new class (new AutowiringContainer()) implements ContainerInterface {
            public RecursiveTypeMapperInterface $recursiveTypeMapper;
            public object|null $askedFor = null;
            private bool $isAsking = false;

            public function __construct(private readonly ContainerInterface $container)
            {
            }

            public function get(string $id): mixed
            {
                if ($id === ContactFactory::class && ! $this->isAsking) {
                    $this->isAsking = true;
                    $this->askedFor = $this->recursiveTypeMapper->mapNameToType('ContactInput');
                }

                return $this->container->get($id);
            }

            public function has(string $id): bool
            {
                return $this->container->has($id);
            }
        };
        $container->recursiveTypeMapper = $this->createFactoryContext(
            namespaces: ['TheCodingMachine\GraphQLite\Tests\Fixtures\Integration'],
            container: $container,
        )->recursiveTypeMapper;

        $type = $container->recursiveTypeMapper->{$method}($argument);

        $this->assertInstanceOf(ResolvableMutableInputObjectType::class, $type);
        $this->assertSame($type, $container->askedFor);
        $this->assertSame(['name', 'birthDate', 'photo', 'manager', 'relations'], array_keys($type->getFields()));
    }

    public function testObjectTypeOfAnInterface(): void
    {
        $interface = new MutableInterfaceType(['name' => 'Countable', 'fields' => ['count' => Type::int()]], Countable::class);

        $recursiveTypeMapper = $this->createRecursiveTypeMapper(new StaticTypeMapper([Countable::class => $interface]));
        $generatedType = $recursiveTypeMapper->mapClassToObjectType(ArrayObject::class, $interface);
        $this->assertSame('CountableImpl', $generatedType->name);
        $this->assertSame([$interface], $generatedType->getInterfaces());
        $this->assertSame($generatedType, $recursiveTypeMapper->mapClassToObjectType(ArrayObject::class, $interface));
        $this->assertSame([Countable::class => $generatedType], $recursiveTypeMapper->getOutputTypes());

        $arrayObjectType = new MutableObjectType(['name' => 'ArrayObject'], ArrayObject::class);
        $recursiveTypeMapper = $this->createRecursiveTypeMapper(new StaticTypeMapper([
            Countable::class => $interface,
            ArrayObject::class => $arrayObjectType,
        ]));
        $this->assertSame($arrayObjectType, $recursiveTypeMapper->mapClassToObjectType(ArrayObject::class, $interface));
        $this->assertSame(
            [Countable::class => $interface, ArrayObject::class => $arrayObjectType],
            $recursiveTypeMapper->getOutputTypes(),
        );

        $anonymous = new class implements Countable {
            public function count(): int
            {
                return 0;
            }
        };
        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('Class "Countable@anonymous" was returned for GraphQL interface "Countable" but has no GraphQL type, while other classes implementing it have one. Add a #[Type] attribute to "Countable@anonymous".');
        $recursiveTypeMapper->mapClassToObjectType($anonymous::class, $interface);
    }

    public function testNoObjectTypeWithoutAnInterface(): void
    {
        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('cannot map class "' . TestObject::class . '" to a known GraphQL type.');
        $this->createRecursiveTypeMapper(new CompositeTypeMapper())->mapClassToObjectType(TestObject::class);
    }

    /** A type that is only found by its name gets the extensions of the name alone */
    #[TestWith(['mapClassToType', ClassB::class, [ClassB::class, 'ClassB']])]
    #[TestWith(['mapNameToType', 'ClassB', [ClassB::class, 'ClassB']])]
    #[TestWith(['mapNameToType', 'ClassBSummary', ['ClassBSummary']])]
    public function testExtensionsOfTheClassComeBeforeThoseOfTheName(string $method, string $argument, array $expected): void
    {
        $extended = [];
        $typeMapper = new CompositeTypeMapper();
        $typeMapper->addTypeMapper(new StaticTypeMapper(
            types: [ClassA::class => new ObjectType(['name' => 'ClassA', 'fields' => []]), ClassB::class => new ObjectType(['name' => 'ClassB', 'fields' => []])],
            notMappedTypes: [new MutableObjectType(['name' => 'ClassBSummary', 'fields' => []], ClassB::class)],
        ));
        $typeMapper->addTypeMapper(new TestTypeExtender(static function (string $classOrName) use (&$extended): void {
            $extended[] = $classOrName;
        }));

        $this->createRecursiveTypeMapper($typeMapper)->{$method}($argument);

        $this->assertSame($expected, $extended);
    }

    /** An extension may be made by a service that asks for the type of a field, and then fail */
    public function testTheInterfaceOfATypeThatFailedIsBuiltAgain(): void
    {
        $listed = $this->createStub(TypeMapperInterface::class);
        $listed->method('getSupportedClasses')->willReturn([ClassA::class, ClassB::class]);
        $listed->method('mapClassToType')->willReturnCallback(static fn (string $className): MutableObjectType => new MutableObjectType(
            ['name' => (new ReflectionClass($className))->getShortName(), 'fields' => ['foo' => Type::string()]],
            $className,
        ));
        $failed = false;
        $typeMapper = new CompositeTypeMapper();
        $typeMapper->addTypeMapper($listed);
        $typeMapper->addTypeMapper(new TestTypeExtender(static function () use (&$recursiveTypeMapper, &$failed): void {
            if ($failed) {
                return;
            }

            $failed = true;
            $recursiveTypeMapper->mapClassToInterfaceOrType(ClassA::class);

            throw new RuntimeException('extending');
        }));
        $recursiveTypeMapper = $this->createRecursiveTypeMapper($typeMapper);

        try {
            $recursiveTypeMapper->mapClassToInterfaceOrType(ClassA::class);
            $this->fail('The extension did not fail');
        } catch (RuntimeException $e) {
            $this->assertSame('extending', $e->getMessage());
        }

        $interface = $recursiveTypeMapper->mapClassToInterfaceOrType(ClassA::class);
        $this->assertInstanceOf(InterfaceFromObjectType::class, $interface);
        $this->assertSame(['foo'], $interface->getFieldNames());
    }
}
