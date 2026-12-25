<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Mappers;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use LogicException;
use PHPUnit\Framework\Attributes\TestWith;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\ClassFinderTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\StaticClassListTypeMapperFactory;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Tests\AbstractQueryProvider;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\ClassNotFoundException;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Type as TypeAttribute;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\FailedResolvingInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types\FooInterface;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Annotations\ClassWithInvalidExtendTypeAnnotation;
use TheCodingMachine\GraphQLite\Tests\Fixtures\BadExtendType\BadExtendType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\BadExtendType2\BadExtendType2;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderCustomTypeMapper\Types\TestCustomMapperObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\LazyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes\ChildTestFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\FooBar;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types\FilterDecorator;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\MockResolvableInputObjectType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\NonInstantiableInput\AbstractFoo;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestInput;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject2;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Types\FooExtendType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Types\FooType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Types\TestFactory;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\Tests\Loggers\ExceptionLogger;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Types\MutableInterfaceType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use Traversable;

use function array_filter;
use function array_keys;
use function str_contains;

class ClassFinderTypeMapperTest extends AbstractQueryProvider
{
    public function testClassFinderTypeMapper(): void
    {
        $container = new LazyContainer([
            FooType::class => static function () {
                return new FooType();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Types'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $this->assertSame([TestObject::class], $mapper->getSupportedClasses());
        $this->assertInstanceOf(ObjectType::class, $mapper->mapClassToType(TestObject::class));
        $this->assertInstanceOf(ObjectType::class, $mapper->mapNameToType('Foo'));
        $this->assertNull($mapper->mapNameToType('NotExists'));

        // Again to test cache
        $anotherMapperSameCache = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Types'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);
        $this->assertInstanceOf(ObjectType::class, $anotherMapperSameCache->mapClassToType(TestObject::class));
        $this->assertInstanceOf(ObjectType::class, $anotherMapperSameCache->mapNameToType('Foo'));

        $this->assertNull($mapper->mapClassToType(stdClass::class));
    }

    public function testClassFinderTypeMapperDuplicateTypesException(): void
    {
        $container = new LazyContainer([
            TestType::class => static function () {
                return new TestType();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateTypes'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $this->getClassFinderComputedCache());

        $this->expectException(DuplicateMappingException::class);
        $mapper->mapClassToType(TestType::class);
    }

    public function testClassFinderTypeMapperDuplicateInputsException(): void
    {
        $container = new LazyContainer([
            TestInput::class => static function () {
                return new TestInput();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateInputs'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $this->getClassFinderComputedCache());

        $this->expectException(DuplicateMappingException::class);
        $mapper->mapClassToInputType(TestInput::class);
    }

    public function testClassFinderTypeMapperDuplicateInputTypesException(): void
    {
        $container = new LazyContainer([
            /*TestType::class => function() {
                return new TestType();
            }*/
        ]);

        $typeGenerator = $this->getTypeGenerator();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateInputTypes'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $this->getClassFinderComputedCache());

        $caught = false;
        try {
            $mapper->mapClassToInputType(TestObject::class);
        } catch (DuplicateMappingException $e) {
            // Depending on the environment, one of the messages can be returned.
            $this->assertContains(
                $e->getMessage(),
                [
                    'The class \'TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject\' should be mapped to only one GraphQL Input type. Two methods are pointing via the @Factory annotation to this class: \'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateInputTypes\TestFactory::myFactory\' and \'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateInputTypes\TestFactory2::myFactory\'',
                    'The class \'TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject\' should be mapped to only one GraphQL Input type. Two methods are pointing via the @Factory annotation to this class: \'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateInputTypes\TestFactory2::myFactory\' and \'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateInputTypes\TestFactory::myFactory\'',
                ],
            );
            $caught = true;
        }
        $this->assertTrue($caught, 'DuplicateMappingException is thrown');
    }

    public function testClassFinderTypeMapperInheritedInputTypesException(): void
    {
        $container = new LazyContainer([
            ChildTestFactory::class => static function () {
                return new ChildTestFactory();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputTypes'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $this->getClassFinderComputedCache());

        //$this->expectException(DuplicateMappingException::class);
        //$this->expectExceptionMessage('The class \'TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject\' should be mapped to only one GraphQL Input type. Two methods are pointing via the @Factory annotation to this class: \'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateInputTypes\TestFactory::myFactory\' and \'TheCodingMachine\GraphQLite\Tests\Fixtures\DuplicateInputTypes\TestFactory2::myFactory\'');
        $this->assertSame('TestObjectInput', $mapper->mapClassToInputType(TestObject::class)?->name);
    }

    public function testClassFinderTypeMapperClassNotFoundException(): void
    {
        $container = new LazyContainer([
            TestType::class => static function () {
                return new TestType();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\BadClassType'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $this->getClassFinderComputedCache());

        $this->expectException(ClassNotFoundException::class);
        $this->expectExceptionMessage("Could not autoload class 'Foobar' defined in #[Type] attribute of class 'TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\BadClassType\\TestType'");
        $mapper->mapClassToType(TestType::class);
    }

    public function testExtendTypeOfAMissingClassIsRefused(): void
    {
        $mapper = $this->createMapper(new StaticClassFinder([ClassWithInvalidExtendTypeAnnotation::class]), $this->getClassFinderComputedCache());

        $this->expectException(ClassNotFoundException::class);
        $this->expectExceptionMessage("Could not autoload class 'foo' defined in #[ExtendType] attribute of class '" . ClassWithInvalidExtendTypeAnnotation::class . "'");
        $mapper->extendTypeForClass(TestObject::class, $this->getTestObjectType());
    }

    public function testAnInterfaceThatIsItsOwnTypeHasToBeTheDefault(): void
    {
        $mapper = $this->createMapper(new StaticClassFinder([InterfaceNotTheDefault::class]), $this->getClassFinderComputedCache());

        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage('Problem in attribute #[Type] for interface "' . InterfaceNotTheDefault::class . '": you cannot use the default="false" attribute on interfaces');
        $mapper->mapNameToType('InterfaceNotTheDefault');
    }

    public function testAnotherTypeOfAnInterfaceNeedNotBeTheDefault(): void
    {
        $mapper = $this->createMapper(new StaticClassFinder([ShortFooType::class]), $this->getClassFinderComputedCache());

        $this->assertInstanceOf(MutableInterfaceType::class, $mapper->mapNameToType('ShortFoo'));
        $this->assertNull($mapper->mapClassToType(FooInterface::class));
    }

    public function testClassFinderTypeMapperInputType(): void
    {
        $container = new LazyContainer([
            FooType::class => static function () {
                return new FooType();
            },
            TestFactory::class => static function () {
                return new TestFactory();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Types'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $inputType = $mapper->mapClassToInputType(TestObject::class);

        $this->assertSame('TestObjectInput', $inputType->name);

        // Again to test cache
        $anotherMapperSameCache = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Types'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $this->assertSame('TestObjectInput', $anotherMapperSameCache->mapClassToInputType(TestObject::class)->name);

        $this->assertNull($mapper->mapClassToInputType(TestType::class));
    }

    public function testClassFinderTypeMapperExtend(): void
    {
        $container = new LazyContainer([
            FooType::class => static function () {
                return new FooType();
            },
            FooExtendType::class => static function () {
                return new FooExtendType();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Types'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $type = $mapper->mapClassToType(TestObject::class);

        $mapper->extendTypeForClass(stdClass::class, $type);
        $mapper->extendTypeForName('NotExists', $type);
        $type->freeze();
        $this->assertNotContains('customExtendedField', $type->getFieldNames());

        $extend = static function (ClassFinderTypeMapper $mapper, string $by): array {
            $type = new MutableObjectType(['name' => 'TestObject', 'fields' => ['test' => Type::string()]]);
            $by === 'class' ? $mapper->extendTypeForClass(TestObject::class, $type) : $mapper->extendTypeForName('TestObject', $type);
            $type->freeze();

            return $type->getFieldNames();
        };
        $extendedFields = ['test', 'customExtendedField'];
        $this->assertSame($extendedFields, $extend($mapper, 'class'));
        $this->assertSame(['test'], $extend($mapper, 'name'));

        // Again to test cache
        $anotherMapperSameCache = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Types'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);
        $this->assertSame($extendedFields, $extend($anotherMapperSameCache, 'class'));
        $this->assertSame(['test'], $extend($anotherMapperSameCache, 'name'));
    }

    public function testAnInterfaceIsExtendedByItsName(): void
    {
        $schema = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer())))
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendInterfaceByName')
            ->createSchema();
        $schema->assertValid();

        $this->assertSame(
            ['data' => ['shape' => ['__typename' => 'Square', 'name' => 'square', 'title' => 'SQUARE', 'area' => 4.0]]],
            GraphQL::executeQuery($schema, '{ shape { __typename name title area } }')->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS),
        );
    }

    /** The scan maps no type, because mapping one asks for its extensions and starts the scan again */
    #[TestWith([true])]
    #[TestWith([false])]
    public function testExtensionsAreScannedOnce(bool $devMode): void
    {
        $cache = new class (new ArrayAdapter()) extends Psr16Cache {
            /** @var list<string> */
            public array $written = [];

            public function setMultiple($values, $ttl = null): bool
            {
                $this->written = [...$this->written, ...array_keys($values)];

                return parent::setMultiple($values, $ttl);
            }
        };

        (new SchemaFactory($cache, new AutowiringContainer()))
            ->devMode($devMode)
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\Integration')
            ->setAuthenticationService(new VoidAuthenticationService())
            ->setAuthorizationService(new VoidAuthorizationService())
            ->createSchema()
            ->assertValid();

        $this->assertCount(1, array_filter($cache->written, static fn (string $key): bool => str_contains($key, 'typeExtensions.')));
    }

    public function testTargetsOfExtensionsAreCheckedBeforeTheScanIsCached(): void
    {
        $classFinderComputedCache = $this->getClassFinderComputedCache();
        $extend = function (bool $isExtendable, int $checks) use ($classFinderComputedCache): void {
            $recursiveTypeMapper = $this->createMock(RecursiveTypeMapperInterface::class);
            $recursiveTypeMapper->method('findClosestMatchingParent')->willReturnArgument(0);
            $recursiveTypeMapper->method('mapNameToType')->willThrowException(TypeNotFoundException::createError('Workshop'));
            $recursiveTypeMapper->expects($this->exactly($checks))->method('isExtendable')->with('Workshop')->willReturn($isExtendable);

            $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\ExtendHandBuiltType'), $this->getTypeGenerator(), $this->getInputTypeGenerator(), $this->getInputTypeUtils(), new EmptyContainer(), new NamingStrategy(), $recursiveTypeMapper, $classFinderComputedCache);
            $mapper->extendTypeForName('Other', new MutableObjectType(['name' => 'Other']));
        };

        foreach ([1, 2] as $request) {
            try {
                $extend(isExtendable: false, checks: 1);
                $this->fail('The unknown type was not refused on request ' . $request);
            } catch (TypeNotFoundException) {
            }
        }

        $extend(isExtendable: true, checks: 1);
        $extend(isExtendable: true, checks: 0);
    }

    public function testEmptyClassFinderTypeMapper(): void
    {
        $container = new LazyContainer([]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Controllers'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $this->assertSame([], $mapper->getSupportedClasses());
    }

    public function testClassFinderTypeMapperDecorate(): void
    {
        $container = new LazyContainer([
            FilterDecorator::class => static function () {
                return new FilterDecorator();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Types'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $inputType = new MockResolvableInputObjectType(['name' => 'FilterInput']);

        $mapper->decorateInputTypeForName('FilterInput', $inputType);

        $this->assertCount(3, $inputType->getDecorators());

        $mapper->decorateInputTypeForName('NotExists', $inputType);

        $this->assertCount(3, $inputType->getDecorators());
    }

    public function testInvalidName(): void
    {
        $container = new LazyContainer([
            FooType::class => static function () {
                return new FooType();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\Types'), $typeGenerator, $this->getInputTypeGenerator(), $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $this->getClassFinderComputedCache());

        $inputType = new MockResolvableInputObjectType(['name' => 'foo']);
        $mapper->extendTypeForName('{}()/\\@:', new MutableObjectType(['name' => 'foo']));
        $mapper->decorateInputTypeForName('{}()/\\@:', $inputType);

        $this->assertSame([], $inputType->getDecorators());
        $this->assertNull($mapper->mapNameToType('{}()/\\@:'));
    }

    public function testClassFinderTypeMapperExtendBadName(): void
    {
        $container = new LazyContainer([
            FooType::class => static function () {
                return new FooType();
            },
            FooExtendType::class => static function () {
                return new FooExtendType();
            },
            BadExtendType::class => static function () {
                return new BadExtendType();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\BadExtendType'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $testObjectType = new MutableObjectType([
            'name'    => 'TestObject',
            'fields'  => [
                'test'   => Type::string(),
            ],
        ]);

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For @ExtendType(name="TestObjectInput") annotation declared in class "TheCodingMachine\GraphQLite\Tests\Fixtures\BadExtendType\BadExtendType", the pointed at GraphQL type cannot be extended. You can only target types extending the MutableObjectType (like types created with the @Type annotation).');
        $mapper->extendTypeForName('TestObject', $testObjectType);
    }

    public function testClassFinderTypeMapperExtendBadClass(): void
    {
        $container = new LazyContainer([
            FooType::class => static function () {
                return new FooType();
            },
            FooExtendType::class => static function () {
                return new FooExtendType();
            },
            BadExtendType2::class => static function () {
                return new BadExtendType2();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\BadExtendType2'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $testObjectType = new MutableObjectType([
            'name'    => 'TestObject',
            'fields'  => [
                'test'   => Type::string(),
            ],
        ]);

        $this->expectException(CannotMapTypeException::class);
        $this->expectExceptionMessage('For @ExtendType(class="Exception") annotation declared in class "TheCodingMachine\GraphQLite\Tests\Fixtures\BadExtendType2\BadExtendType2", cannot map class "Exception" to a known GraphQL type. Check your TypeMapper configuration.');
        $mapper->extendTypeForName('TestObject', $testObjectType);
    }

    public function testNonInstantiableType(): void
    {
        $container = new LazyContainer([
            FooType::class => static function () {
                return new FooType();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\NonInstantiableType'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage('Class "TheCodingMachine\GraphQLite\Tests\Fixtures\NonInstantiableType\AbstractFooType" annotated with @Type(class="TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject") must be instantiable.');
        $mapper->mapClassToType(TestObject::class);
    }

    public function testNonInstantiableInput(): void
    {
        $container = new LazyContainer([]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();
        $mapper = new ClassFinderTypeMapper($this->getClassFinder('TheCodingMachine\GraphQLite\Tests\Fixtures\NonInstantiableInput'), $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        $this->expectException(FailedResolvingInputType::class);
        $this->expectExceptionMessage("Class 'TheCodingMachine\GraphQLite\Tests\Fixtures\NonInstantiableInput\AbstractFoo' annotated with @Input must be instantiable.");
        $mapper->mapClassToInputType(AbstractFoo::class);
    }

    public function testEndToEnd(): void
    {
        $container = new LazyContainer([
            FooType::class => static function () {
                return new FooType();
            },
            FooExtendType::class => static function () {
                return new FooExtendType();
            },
        ]);

        $typeGenerator = $this->getTypeGenerator();
        $inputTypeGenerator = $this->getInputTypeGenerator();

        $classFinderComputedCache = $this->getClassFinderComputedCache();

        // todo
        $arrayAdapter = new ArrayAdapter();
        $arrayAdapter->setLogger(new ExceptionLogger());
        $schemaFactory = new SchemaFactory(new Psr16Cache($arrayAdapter), new BasicAutoWiringContainer(new EmptyContainer()));
        $schemaFactory->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderTypeMapper\Types');
        $schemaFactory->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderTypeMapper\Controllers');
        $schemaFactory->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderCustomTypeMapper\Controllers');

        $classFinder = $this->getClassFinder([
//            'TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderCustomTypeMapper\Controllers',
            'TheCodingMachine\GraphQLite\Tests\Fixtures\ClassFinderCustomTypeMapper\Types',
        ]);
        $mapper = new ClassFinderTypeMapper($classFinder, $typeGenerator, $inputTypeGenerator, $this->getInputTypeUtils(), $container, new NamingStrategy(), $this->getTypeMapper(), $classFinderComputedCache);

        // Register the class finder type mapper in your application using the SchemaFactory instance
//        $schemaFactory->addTypeMapper($mapper);

        // ----
        $schemaFactory->addTypeMapperFactory(new StaticClassListTypeMapperFactory([TestCustomMapperObject::class]));

        $schema = $schemaFactory->createSchema();

        $schema->validate();

        $queryString = '
            query {
                legacyObject {
                    foo
                }
                customMapperObject {
                    foo
                }
            }
        ';

        $result = GraphQL::executeQuery(
            $schema,
            $queryString,
        );

        $this->assertSame([
            'data' => [
                'legacyObject' => ['foo' => 42],
                'customMapperObject' => ['foo' => 42],
            ],
//            'legacyObject' => ['foo' => 42],
        ], $result->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS));
    }

    public function testSeveralInputsOfOneClassAreFoundWithAColdAndAWarmCache(): void
    {
        $cache = $this->getClassFinderComputedCache();
        $classFinder = new StaticClassFinder([FooBar::class, TestFactory::class]);

        foreach (['cold', 'warm'] as $state) {
            $mapper = $this->createMapper($state === 'cold' ? $classFinder : new HashOnlyClassFinder($classFinder), $cache);

            $this->assertSame('FooBarInput', $mapper->mapClassToInputType(FooBar::class)?->name, $state);
            $this->assertSame('FooBarInput', $mapper->mapNameToType('FooBarInput')?->name, $state);
            $this->assertSame('FooBarUpdateInput', $mapper->mapNameToType('FooBarUpdateInput')?->name, $state);

            $this->assertSame('TestObjectInput', $mapper->mapClassToInputType(TestObject::class)?->name, $state);
            $this->assertSame('TestObject2Input', $mapper->mapClassToInputType(TestObject2::class)?->name, $state);
            $this->assertSame('TestObject2Input', $mapper->mapNameToType('TestObject2Input')?->name, $state);

            $decorated = new MockResolvableInputObjectType(['name' => 'InputObject']);
            $mapper->decorateInputTypeForName('InputObject', $decorated);
            $this->assertCount(1, $decorated->getDecorators(), $state);
        }
    }

    public function testTwoInputsOfOneNameOnOneClassAreRefused(): void
    {
        $mapper = $this->createMapper(new StaticClassFinder([TwoInputsOfOneName::class]), $this->getClassFinderComputedCache());

        $this->expectException(DuplicateMappingException::class);
        $this->expectExceptionMessage("The input type 'Same' is created 2 times in '" . TwoInputsOfOneName::class . "'");
        $mapper->mapNameToType('Same');
    }

    private function createMapper(ClassFinder $classFinder, ClassFinderComputedCache $cache): ClassFinderTypeMapper
    {
        return new ClassFinderTypeMapper(
            $classFinder,
            $this->getTypeGenerator(),
            $this->getInputTypeGenerator(),
            $this->getInputTypeUtils(),
            new AutowiringContainer(),
            new NamingStrategy(),
            $this->getTypeMapper(),
            $cache,
        );
    }
}

#[TypeAttribute(default: false)]
interface InterfaceNotTheDefault
{
}

#[TypeAttribute(class: FooInterface::class, default: false)]
class ShortFooType
{
}

#[Input(name: 'Same')]
#[Input(name: 'Same', default: false)]
class TwoInputsOfOneName
{
}

/** A finder for a warm cache, which reads the hash and scans nothing */
class HashOnlyClassFinder implements ClassFinder
{
    public function __construct(private readonly ClassFinder $classFinder)
    {
    }

    public function withPathFilter(callable $filter): ClassFinder
    {
        throw new LogicException('Nothing is scanned with a warm cache');
    }

    public function hash(): string
    {
        return $this->classFinder->hash();
    }

    public function getIterator(): Traversable
    {
        throw new LogicException('Nothing is scanned with a warm cache');
    }
}
