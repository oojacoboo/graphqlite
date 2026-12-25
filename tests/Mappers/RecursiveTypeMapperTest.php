<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Mappers;

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\ObjectType;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\ClassFinderTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\CompositeTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Filter;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassA;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassB;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Interfaces\ClassC;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\TypeRegistry;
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

        $this->assertTrue($recursiveTypeMapper->canMapNameToType('Foobar'));
        $this->assertSame($objectType, $recursiveTypeMapper->mapNameToType('Foobar'));
    }

    public function testMapNameToType2(): void
    {
        $recursiveMapper = $this->getTypeMapper();

        $this->assertTrue($recursiveMapper->canMapNameToType('ClassA'));
        $this->assertTrue($recursiveMapper->canMapNameToType('ClassB'));
        $this->assertTrue($recursiveMapper->canMapNameToType('ClassAInterface'));
        $this->assertFalse($recursiveMapper->canMapNameToType('NotExists'));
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

        $this->assertFalse($recursiveTypeMapper->canMapClassToInputType(ClassC::class));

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
}
