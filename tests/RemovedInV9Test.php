<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Closure;
use GraphQL\Language\AST\InputValueDefinitionNode;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Annotations\Exceptions\IncompatibleAnnotationsException;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Annotations\TypeInterface;
use TheCodingMachine\GraphQLite\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Containers\LazyContainer;
use TheCodingMachine\GraphQLite\Directives\DirectiveLocation;
use TheCodingMachine\GraphQLite\Directives\DirectiveRegistry;
use TheCodingMachine\GraphQLite\Directives\Discovery\DirectiveClassFinder;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\InputField;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\InputObjectTypeDescriptor;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Mappers\CompositeTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryContext;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Middlewares\FieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputObjectTypeHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\ObjectTypeHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\SourceInputPropertyResolver;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\ObjectTypeDescriptor;
use TheCodingMachine\GraphQLite\Parameters\InputTypeProperty;
use TheCodingMachine\GraphQLite\PrefetchBuffer;
use TheCodingMachine\GraphQLite\Reflection\ReflectionInterfaceUtils;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\TypeMismatchRuntimeException;
use TheCodingMachine\GraphQLite\TypeRegistry;
use TheCodingMachine\GraphQLite\Types\ArgumentResolver;
use Throwable;

use function sort;

/** Code that GraphQLite 9 removes: each call raises its notice and still works, and what the notice says to use is silent. */
final class RemovedInV9Test extends TestCase
{
    use CollectsDeprecations;

    public string $title = 'Untitled';

    /** @return iterable<string, array{list<string>, Closure(self): void}> */
    public static function removedProvider(): iterable
    {
        yield 'containers' => [
            [
                BasicAutoWiringContainer::class . ' is deprecated and removed in GraphQLite 9. Use any PSR-11 container.',
                EmptyContainer::class . ' is deprecated and removed in GraphQLite 9. Use any PSR-11 container.',
                LazyContainer::class . ' is deprecated and removed in GraphQLite 9. Use any PSR-11 container.',
            ],
            static function (self $test): void {
                $empty = new class () extends EmptyContainer {
                };
                $lazy = new LazyContainer(['service' => static fn (): stdClass => new stdClass()]);
                $test->assertFalse($empty->has('service'));
                $test->assertInstanceOf(stdClass::class, (new BasicAutoWiringContainer($lazy))->get('service'));
            },
        ];
        yield 'InputTypeProperty::getPropertyName()' => [
            ['InputTypeProperty::getPropertyName() is deprecated and removed in GraphQLite 9. Read the name of the ReflectionProperty you passed to mapInputProperty().'],
            static function (self $test): void {
                $property = new InputTypeProperty('title', 'name', Type::string(), '', false, null, false, new ArgumentResolver());
                $test->assertSame('title', $property->getPropertyName());
            },
        ];
        yield 'PrefetchBuffer::purgeResult()' => [
            ['PrefetchBuffer::purgeResult() is deprecated and removed in GraphQLite 9. Use a new context for each operation.'],
            static function (self $test): void {
                $source = new stdClass();
                $buffer = new PrefetchBuffer();
                $buffer->storeResult($source, 1);
                $buffer->purgeResult($source);
                $test->assertFalse($buffer->hasResult($source));
            },
        ];
        yield 'InputField, $additionalConfig' => [
            ['The $additionalConfig argument of InputField::__construct() is deprecated and removed in GraphQLite 9. Set the values on the InputFieldDescriptor; an astNode goes on the field once it is built.'],
            static function (self $test): void {
                $descriptor = $test->inputFieldDescriptor();
                $astNode = new InputValueDefinitionNode([]);
                $field = new InputField('title', $descriptor->getType(), [], $descriptor->getOriginalResolver(), $descriptor->getResolver(), false, null, false, false, null, ['description' => 'Text', 'defaultValue' => 'None', 'astNode' => $astNode]);
                $test->assertSame(['Text', 'None', $astNode], [$field->description, $field->defaultValue, $field->astNode]);
            },
        ];
        yield 'ReflectionInterfaceUtils::getDirectlyImplementedInterfaces()' => [
            ['ReflectionInterfaceUtils::getDirectlyImplementedInterfaces() is deprecated and removed in GraphQLite 9. Copy the method if you need it.'],
            static fn (self $test) => $test->assertSame([], ReflectionInterfaceUtils::getDirectlyImplementedInterfaces(new ReflectionClass(stdClass::class))),
        ];
        yield 'IncompatibleAnnotationsException::middlewareAnnotationsUnsupported()' => [
            ['IncompatibleAnnotationsException::middlewareAnnotationsUnsupported() is deprecated and removed in GraphQLite 9. Throw an exception of your own.'],
            static fn (self $test) => $test->assertStringContainsString('Middleware', IncompatibleAnnotationsException::middlewareAnnotationsUnsupported()->getMessage()),
        ];
        yield 'TypeMismatchRuntimeException::unexpectedNullValue(), no type' => [
            ['TypeMismatchRuntimeException::unexpectedNullValue() without a type is deprecated and refused in GraphQLite 9. Pass the expected type.'],
            static fn (self $test) => $test->assertSame('Unexpected null value for non nullable field.', TypeMismatchRuntimeException::unexpectedNullValue()->getMessage()),
        ];
        yield 'DirectiveLocation::isTypeSystem()' => [
            ['DirectiveLocation::isTypeSystem() is deprecated and removed in GraphQLite 9.'],
            static fn (self $test) => $test->assertTrue(DirectiveLocation::OBJECT->isTypeSystem()),
        ];
        yield 'DirectiveRegistry::hasAny()' => [
            ['DirectiveRegistry::hasAny() is deprecated and removed in GraphQLite 9. Use webonyxDirectives() !== [].'],
            static fn (self $test) => $test->assertFalse($test->directiveRegistry()->hasAny()),
        ];
        yield 'RecursiveTypeMapper, $ttl' => [
            ['The $ttl argument of RecursiveTypeMapper::__construct() is deprecated and removed in GraphQLite 9. Set the lifetime on the PSR-16 cache.'],
            static fn (self $test) => $test->assertSame([], $test->recursiveTypeMapper(ttl: 2)->getOutputTypes()),
        ];
        yield 'RecursiveTypeMapper::canMapClassToInputType()' => [
            ['RecursiveTypeMapper::canMapClassToInputType() is deprecated and removed in GraphQLite 9. Call mapClassToInputType() and catch CannotMapTypeExceptionInterface.'],
            static fn (self $test) => $test->assertFalse($test->recursiveTypeMapper()->canMapClassToInputType(stdClass::class)),
        ];
        yield 'RecursiveTypeMapper::canMapNameToType()' => [
            ['RecursiveTypeMapper::canMapNameToType() is deprecated and removed in GraphQLite 9. Call mapNameToType() and catch TypeNotFoundException.'],
            static fn (self $test) => $test->assertFalse($test->recursiveTypeMapper()->canMapNameToType('Missing')),
        ];
        yield 'InputFieldDescriptor::withIsUpdate()' => [
            ['InputFieldDescriptor::withIsUpdate() is deprecated and removed in GraphQLite 9. Remove the call, or use withHasDefaultValue(false) instead of withIsUpdate(true).'],
            static function (self $test): void {
                $field = InputField::fromFieldDescriptor($test->inputFieldDescriptor()->withIsUpdate(true));
                $test->assertFalse($field->defaultValueExists());
                $advised = InputField::fromFieldDescriptor($test->inputFieldDescriptor()->withHasDefaultValue(false));
                $test->assertEquals([$field->getType(), false], [$advised->getType(), $advised->defaultValueExists()]);
            },
        ];
        yield 'SchemaFactory::addControllerNamespace()' => [
            ['Using SchemaFactory::addControllerNamespace() is deprecated in favor of SchemaFactory::addNamespace(). Removed in GraphQLite 9.'],
            static fn (self $test) => $test->assertNamespaceIsAdded('addControllerNamespace'),
        ];
        yield 'SchemaFactory::addTypeNamespace()' => [
            ['Using SchemaFactory::addTypeNamespace() is deprecated in favor of SchemaFactory::addNamespace(). Removed in GraphQLite 9.'],
            static fn (self $test) => $test->assertNamespaceIsAdded('addTypeNamespace'),
        ];
        yield 'SchemaFactory::setGlobTTL()' => [
            ['Using SchemaFactory::setGlobTTL() is deprecated in favor of SchemaFactory::devMode() and SchemaFactory::prodMode(). Removed in GraphQLite 9.'],
            static function (self $test): void {
                $devMode = new ReflectionProperty(SchemaFactory::class, 'devMode');
                $test->assertFalse($devMode->getValue($test->schemaFactory()->setGlobTTL(null)));
                $test->assertTrue($devMode->getValue($test->schemaFactory()->setGlobTTL(2)));
            },
        ];
    }

    /**
     * @param list<string> $expected In alphabetical order
     * @param Closure(self): void $run
     */
    #[DataProvider('removedProvider')]
    public function testRemovedCodeRaisesANoticeOnceAndWorks(array $expected, Closure $run): void
    {
        $notices = $this->collectDeprecations(function () use ($run): void {
            $run($this);
            $run($this);
        });
        sort($notices);

        $this->assertSame($expected, $notices);
    }

    public function testReplacementsRaiseNothing(): void
    {
        $notices = $this->collectDeprecations(function (): void {
            $descriptor = $this->inputFieldDescriptor();

            $field = InputField::fromFieldDescriptor($descriptor->withDescription('Text')->withUndefinedWhenOmitted(true));
            $this->assertSame('Text', $field->description);
            $this->assertSame('Untitled', $field->defaultValue);
            $this->assertTrue($field->isUndefinedWhenOmitted());

            $nullable = $descriptor->getType();
            $this->assertInstanceOf(NonNull::class, $nullable);
            $optional = InputField::fromFieldDescriptor($descriptor->withType($nullable->getWrappedType())->withHasDefaultValue(false));
            $this->assertFalse($optional->defaultValueExists());

            $this->assertSame(
                'Unexpected null value for non nullable field. Expected: "String"',
                TypeMismatchRuntimeException::unexpectedNullValue(Type::string())->getMessage(),
            );

            $this->assertSame([], $this->directiveRegistry()->webonyxDirectives());
            $this->assertFalse(DirectiveLocation::OBJECT->isExecutable());

            $mapper = $this->recursiveTypeMapper();
            $this->assertNull($mapper->findClosestMatchingParent(stdClass::class));
            $this->assertThrows(TypeNotFoundException::class, static fn () => $mapper->mapNameToType('Missing'));
            $this->assertThrows(CannotMapTypeExceptionInterface::class, static fn () => $mapper->mapClassToInputType(stdClass::class));

            $this->assertNamespaceIsAdded('addNamespace');
            $this->schemaFactory()->prodMode()->devMode();
        });

        $this->assertSame([], $notices);
    }

    /** An extension cannot be written on 8.6 without these, so static analysis would report what nobody can change */
    public function testTypesThatExtensionsMustNameAreNotTagged(): void
    {
        $types = [
            FieldHandlerInterface::class,
            InputFieldHandlerInterface::class,
            ObjectTypeHandlerInterface::class,
            InputObjectTypeHandlerInterface::class,
            ObjectTypeDescriptor::class,
            InputObjectTypeDescriptor::class,
            RootTypeMapperFactoryContext::class,
            TypeInterface::class,
            MiddlewareAnnotations::class,
            ParameterAnnotations::class,
        ];
        foreach ($types as $type) {
            $docComment = (string) (new ReflectionClass($type))->getDocComment();
            $this->assertStringContainsString('GraphQLite 9', $docComment, $type);
            $this->assertStringNotContainsString('@deprecated', $docComment, $type);
        }
    }

    /** @param class-string $exception */
    private function assertThrows(string $exception, callable $run): void
    {
        try {
            $run();
        } catch (Throwable $thrown) {
            $this->assertInstanceOf($exception, $thrown);

            return;
        }

        $this->fail('Nothing was thrown');
    }

    private function assertNamespaceIsAdded(string $method): void
    {
        $factory = $this->schemaFactory()->{$method}('App');

        $this->assertSame(['App'], (new ReflectionProperty(SchemaFactory::class, 'namespaces'))->getValue($factory));
    }

    private function schemaFactory(): SchemaFactory
    {
        return new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer());
    }

    private function inputFieldDescriptor(): InputFieldDescriptor
    {
        $resolver = new SourceInputPropertyResolver(new ReflectionProperty(self::class, 'title'));

        return new InputFieldDescriptor(
            'title',
            Type::nonNull(Type::string()),
            $resolver,
            $resolver,
            hasDefaultValue: true,
            defaultValue: 'Untitled',
        );
    }

    private function directiveRegistry(): DirectiveRegistry
    {
        return new DirectiveRegistry(
            new AnnotationReader(),
            new DirectiveClassFinder(new StaticClassFinder([]), new HardClassFinderComputedCache(new Psr16Cache(new ArrayAdapter()))),
        );
    }

    private function recursiveTypeMapper(int|null $ttl = null): RecursiveTypeMapper
    {
        return new RecursiveTypeMapper(
            new CompositeTypeMapper(),
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            new TypeRegistry(),
            new AnnotationReader(),
            $ttl,
        );
    }
}
