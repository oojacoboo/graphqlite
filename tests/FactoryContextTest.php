<?php

namespace TheCodingMachine\GraphQLite\Tests;

use ReflectionClass;
use stdClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Annotations\Type;
use TheCodingMachine\GraphQLite\Annotations\TypeInterface;
use TheCodingMachine\GraphQLite\Cache\FilesSnapshot;
use TheCodingMachine\GraphQLite\Cache\SnapshotClassBoundCache;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\Mappers\StaticClassListTypeMapperFactory;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Inputs\Validator;

class FactoryContextTest extends AbstractQueryProvider
{
    use CollectsDeprecations;

    const GLOB_TTL_SECONDS = 2;

    public function testContext(): void
    {
        $namingStrategy = new NamingStrategy();
        $container = new EmptyContainer();
        $arrayCache = new Psr16Cache(new ArrayAdapter());
        $classFinder = new StaticClassFinder([]);
        $classFinderComputedCache = new HardClassFinderComputedCache($arrayCache);
        $classBoundCache = new SnapshotClassBoundCache($arrayCache, FilesSnapshot::alwaysUnchanged(...));
        $validator = new Validator();

        $context = new FactoryContext(
            $this->getAnnotationReader(),
            $this->getTypeResolver(),
            $namingStrategy,
            $this->getTypeRegistry(),
            $this->getFieldsBuilder(),
            $this->getTypeGenerator(),
            $this->getInputTypeGenerator(),
            $this->getTypeMapper(),
            $container,
            $arrayCache,
            $validator,
            classFinder: $classFinder,
            classFinderComputedCache: $classFinderComputedCache,
            classBoundCache: $classBoundCache,
        );

        $this->assertSame($this->getAnnotationReader(), $context->getAnnotationReader());
        $this->assertSame($this->getTypeResolver(), $context->getTypeResolver());
        $this->assertSame($namingStrategy, $context->getNamingStrategy());
        $this->assertSame($this->getTypeRegistry(), $context->getTypeRegistry());
        $this->assertSame($this->getFieldsBuilder(), $context->getFieldsBuilder());
        $this->assertSame($this->getTypeGenerator(), $context->getTypeGenerator());
        $this->assertSame($this->getInputTypeGenerator(), $context->getInputTypeGenerator());
        $this->assertSame($this->getTypeMapper(), $context->getRecursiveTypeMapper());
        $this->assertSame($container, $context->getContainer());
        $this->assertSame($arrayCache, $context->getCache());
        $this->assertSame($validator, $context->getInputTypeValidator());
        $this->assertSame($classFinder, $context->getClassFinder());
        $this->assertSame($classFinderComputedCache, $context->getClassFinderComputedCache());
        $this->assertSame($classBoundCache, $context->getClassBoundCache());

        $this->assertSame($context->getTypeResolver(), $context->typeResolver);
        $this->assertSame($context->getNamingStrategy(), $context->namingStrategy);
        $this->assertSame($context->getTypeRegistry(), $context->typeRegistry);
        $this->assertSame($context->getFieldsBuilder(), $context->fieldsBuilder);
        $this->assertSame($context->getTypeGenerator(), $context->typeGenerator);
        $this->assertSame($context->getInputTypeGenerator(), $context->inputTypeGenerator);
        $this->assertSame($context->getRecursiveTypeMapper(), $context->recursiveTypeMapper);
        $this->assertSame($context->getContainer(), $context->container);
        $this->assertSame($context->getCache(), $context->cache);
        $this->assertSame($context->getInputTypeValidator(), $context->inputTypeValidator);
        $this->assertSame($context->getClassFinder(), $context->classFinder);
        $this->assertSame($context->getClassFinderComputedCache(), $context->classFinderComputedCache);

        $notices = $this->collectDeprecations(static function () use ($context): void {
            foreach (['getAnnotationReader', 'getClassBoundCache', 'getCache', 'getRecursiveTypeMapper', 'getContainer'] as $getter) {
                $context->{$getter}();
            }
        });
        $this->assertSame([
            'getAnnotationReader() on a factory context is deprecated and removed in GraphQLite 9. Use AttributeReader.',
            'getClassBoundCache() on a factory context is deprecated and removed in GraphQLite 9. Use $context->cache.',
        ], $notices);
    }

    public function testStaticClassListUsesTheReaderOfTheContext(): void
    {
        $annotationReader = new class extends AnnotationReader {
            public function getTypeAnnotation(ReflectionClass $refClass): TypeInterface|null
            {
                return $refClass->getName() === stdClass::class ? new Type(class: stdClass::class) : parent::getTypeAnnotation($refClass);
            }
        };
        $arrayCache = new Psr16Cache(new ArrayAdapter());
        $context = new FactoryContext(
            $annotationReader,
            $this->getTypeResolver(),
            new NamingStrategy(),
            $this->getTypeRegistry(),
            $this->getFieldsBuilder(),
            $this->getTypeGenerator(),
            $this->getInputTypeGenerator(),
            $this->getTypeMapper(),
            new EmptyContainer(),
            $arrayCache,
            null,
            classFinder: new StaticClassFinder([]),
            classFinderComputedCache: new HardClassFinderComputedCache($arrayCache),
            classBoundCache: new SnapshotClassBoundCache($arrayCache, FilesSnapshot::alwaysUnchanged(...)),
        );

        $this->assertSame([], $this->collectDeprecations(function () use ($context): void {
            $typeMapper = (new StaticClassListTypeMapperFactory([stdClass::class]))->create($context);

            $this->assertSame([stdClass::class], $typeMapper->getSupportedClasses());
        }));
    }
}
