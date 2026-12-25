<?php

namespace TheCodingMachine\GraphQLite\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Cache\FilesSnapshot;
use TheCodingMachine\GraphQLite\Cache\SnapshotClassBoundCache;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryContext;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;

class RootTypeMapperFactoryContextTest extends AbstractQueryProvider
{
    use CollectsDeprecations;

    const GLOB_TTL_SECONDS = 2;

    public function testContext(): void
    {
        $namingStrategy = new NamingStrategy();
        $container = new EmptyContainer();
        $arrayCache = new Psr16Cache(new ArrayAdapter());
        $classFinder = $this->getClassFinder('namespace');
        $classFinderComputedCache = $this->getClassFinderComputedCache();
        $classBoundCache = new SnapshotClassBoundCache($arrayCache, FilesSnapshot::alwaysUnchanged(...));

        $context = new RootTypeMapperFactoryContext(
            $this->getAnnotationReader(),
            $this->getTypeResolver(),
            $namingStrategy,
            $this->getTypeRegistry(),
            $this->getTypeMapper(),
            $container,
            $arrayCache,
            $classFinder,
            $classFinderComputedCache,
            $classBoundCache,
        );

        $this->assertSame($this->getAnnotationReader(), $context->getAnnotationReader());
        $this->assertSame($this->getTypeResolver(), $context->getTypeResolver());
        $this->assertSame($namingStrategy, $context->getNamingStrategy());
        $this->assertSame($this->getTypeRegistry(), $context->getTypeRegistry());
        $this->assertSame($this->getTypeMapper(), $context->getRecursiveTypeMapper());
        $this->assertSame($container, $context->getContainer());
        $this->assertSame($arrayCache, $context->getCache());
        $this->assertSame($classFinder, $context->getClassFinder());
        $this->assertSame($classFinderComputedCache, $context->getClassFinderComputedCache());
        $this->assertSame($classBoundCache, $context->getClassBoundCache());

        $this->assertSame($context->getTypeResolver(), $context->typeResolver);
        $this->assertSame($context->getNamingStrategy(), $context->namingStrategy);
        $this->assertSame($context->getTypeRegistry(), $context->typeRegistry);
        $this->assertSame($context->getRecursiveTypeMapper(), $context->recursiveTypeMapper);
        $this->assertSame($context->getContainer(), $context->container);
        $this->assertSame($context->getCache(), $context->cache);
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
}
