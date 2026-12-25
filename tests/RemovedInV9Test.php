<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Annotations\TypeInterface;
use TheCodingMachine\GraphQLite\Directives\DirectiveLocation;
use TheCodingMachine\GraphQLite\Directives\DirectiveRegistry;
use TheCodingMachine\GraphQLite\Directives\Discovery\DirectiveClassFinder;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\InputField;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeExceptionInterface;
use TheCodingMachine\GraphQLite\Mappers\CompositeTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryContext;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Middlewares\SourceInputPropertyResolver;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\TypeRegistry;
use Throwable;

/** What the notices of 8.6 about removed code said to use */
final class RemovedInV9Test extends TestCase
{
    use CollectsDeprecations;

    public string $title = 'Untitled';

    public function testReplacementsRaiseNothing(): void
    {
        $notices = $this->collectDeprecations(function (): void {
            $descriptor = $this->inputFieldDescriptor();

            $field = new InputField($descriptor->withDescription('Text')->withUndefinedWhenOmitted(true));
            $this->assertSame('Text', $field->description);
            $this->assertSame('Untitled', $field->defaultValue);
            $this->assertTrue($field->isUndefinedWhenOmitted());

            $nullable = $descriptor->getType();
            $this->assertInstanceOf(NonNull::class, $nullable);
            $optional = new InputField($descriptor->withType($nullable->getWrappedType())->withHasDefaultValue(false));
            $this->assertFalse($optional->defaultValueExists());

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

    private function recursiveTypeMapper(): RecursiveTypeMapper
    {
        return new RecursiveTypeMapper(
            new CompositeTypeMapper(),
            new NamingStrategy(),
            new Psr16Cache(new ArrayAdapter()),
            new TypeRegistry(),
            new AnnotationReader(),
        );
    }
}
