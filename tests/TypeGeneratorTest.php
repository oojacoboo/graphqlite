<?php

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Type\Definition\ResolveInfo;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use TheCodingMachine\GraphQLite\Directives\DirectiveApplier;
use TheCodingMachine\GraphQLite\Directives\DirectiveAstBuilder;
use TheCodingMachine\GraphQLite\Directives\DirectiveRegistry;
use TheCodingMachine\GraphQLite\Directives\Discovery\DirectiveClassFinder;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\MissingAnnotationException;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types\ClassA;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types\FooInterface;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types\NotAnnotatedQux;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types\QuxInterface;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\LazyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields\Dog;
use TheCodingMachine\GraphQLite\TypeGenerator;
use stdClass;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TypeFoo;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;

use function array_keys;

class TypeGeneratorTest extends AbstractQueryProvider
{
    private ContainerInterface$container;

    public function setUp(): void
    {
        $this->container = new LazyContainer([
            TypeFoo::class => function() { return new TypeFoo(); },
            stdClass::class => function() { return new stdClass(); }
        ]);
    }

    public function testNameAndFields(): void
    {
        $typeGenerator = $this->getTypeGenerator();

        $type = $typeGenerator->mapAnnotatedObject(TypeFoo::class, $this->getTypeMapper(), $this->container);

        $this->assertSame('TestObject', $type->name);
        $type->freeze();
        $this->assertCount(1, $type->getFields());
    }

    public function testMapAnnotatedObjectException(): void
    {
        $typeGenerator = $this->getTypeGenerator();

        $this->expectException(MissingAnnotationException::class);
        $typeGenerator->mapAnnotatedObject(stdClass::class, $this->getTypeMapper(), $this->container);
    }

    public function testextendAnnotatedObjectException(): void
    {
        $typeGenerator = $this->getTypeGenerator();

        $type = new MutableObjectType([
            'name' => 'foo',
            'fields' => []
        ]);

        $this->expectException(MissingAnnotationException::class);
        $typeGenerator->extendAnnotatedObject(new stdClass(), $type);
    }

    public function testMapAnnotatedObjectReusesTypeRegisteredReentrantlyDuringContainerGet(): void
    {
        // Reproduces the cold-registry race behind #531: instantiating the annotated object via the
        // container reentrantly resolves (and registers) this same type. mapAnnotatedObject must
        // reuse that instance rather than build a duplicate — otherwise RecursiveTypeMapper's
        // identity check throws "Cached type in registry is not the type returned by type mapper."
        // on the first request in long-lived workers (Swoole/RoadRunner/FrankenPHP).
        $typeRegistry = $this->getTypeRegistry();
        $reentrantlyRegistered = new MutableObjectType(['name' => 'TestObject', 'fields' => []], TypeFoo::class);

        $container = new LazyContainer([
            TypeFoo::class => static function () use ($typeRegistry, $reentrantlyRegistered) {
                if (! $typeRegistry->hasType('TestObject')) {
                    $typeRegistry->registerType($reentrantlyRegistered);
                }

                return new TypeFoo();
            },
        ]);

        $directiveRegistry = new DirectiveRegistry(
            $this->getAnnotationReader(),
            new DirectiveClassFinder(new StaticClassFinder([]), $this->getClassFinderComputedCache()),
        );
        $typeGenerator = new TypeGenerator(
            $this->getAnnotationReader(),
            new NamingStrategy(),
            $typeRegistry,
            $container,
            $this->getTypeMapper(),
            $this->getFieldsBuilder(),
            $this->getDocBlockFactory(),
            new DescriptionResolver(true),
            new DirectiveApplier($directiveRegistry, new DirectiveAstBuilder($directiveRegistry)),
        );

        $this->assertSame($reentrantlyRegistered, $typeGenerator->mapAnnotatedObject(TypeFoo::class));
    }

    public function testFieldsOfTheParentComeFirstAndThoseOfInterfacesLast(): void
    {
        $type = $this->createFactoryContext(namespaces: ['TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields'])
            ->recursiveTypeMapper
            ->mapClassToType(Dog::class);

        $this->assertInstanceOf(MutableObjectType::class, $type);
        $this->assertSame(['legs', 'name', 'breed', 'owner'], array_keys($type->getFields()));
        $this->assertSame('The breed or the kennel name', $type->getField('name')->description);
    }

    public function testAnInterfaceResolvesTheTypeOfAnObject(): void
    {
        $mapper = $this->createFactoryContext(namespaces: ['TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types'])->recursiveTypeMapper;
        $info = $this->createStub(ResolveInfo::class);

        $foo = $mapper->mapClassToType(FooInterface::class);
        $this->assertInstanceOf(MutableInterfaceType::class, $foo);
        $this->assertSame($mapper->mapClassToType(ClassA::class), $foo->resolveType(new ClassA(), null, $info));

        $qux = $mapper->mapClassToType(QuxInterface::class);
        $this->assertInstanceOf(MutableInterfaceType::class, $qux);
        $generated = $qux->resolveType(new NotAnnotatedQux(), null, $info);
        $this->assertInstanceOf(MutableObjectType::class, $generated);
        $this->assertSame([$qux], $generated->getInterfaces());

        // An object the mappers know nothing about gets the type of the interface itself
        $this->assertSame($generated, $qux->resolveType(new stdClass(), null, $info));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected object for resolveType. Got: "string"');
        $foo->resolveType('foo', null, $info);
    }
}
