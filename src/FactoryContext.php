<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;
use TheCodingMachine\GraphQLite\Cache\ClassBoundCache;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Types\InputTypeValidatorInterface;
use TheCodingMachine\GraphQLite\Types\TypeResolver;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

/**
 * A context class containing a number of classes created on the fly by SchemaFactory.
 * Those classes are made available to factories implementing QueryProviderFactoryInterface
 * or TypeMapperFactoryInterface
 */
final class FactoryContext
{
    public function __construct(
        private readonly AnnotationReader $annotationReader,
        public readonly TypeResolver $typeResolver,
        public readonly NamingStrategyInterface $namingStrategy,
        public readonly TypeRegistry $typeRegistry,
        public readonly FieldsBuilder $fieldsBuilder,
        public readonly TypeGenerator $typeGenerator,
        public readonly InputTypeGenerator $inputTypeGenerator,
        public readonly RecursiveTypeMapperInterface $recursiveTypeMapper,
        public readonly ContainerInterface $container,
        public readonly CacheInterface $cache,
        public readonly InputTypeValidatorInterface|null $inputTypeValidator,
        public readonly ClassFinder $classFinder,
        public readonly ClassFinderComputedCache $classFinderComputedCache,
        private readonly ClassBoundCache $classBoundCache,
    ) {
    }

    /** @deprecated Use {@see AttributeReader}, which is static. Removed in GraphQLite 9. */
    public function getAnnotationReader(): AnnotationReader
    {
        Deprecation::once(
            'getAnnotationReader() on a factory context is deprecated and removed in GraphQLite 9. Use AttributeReader.',
        );

        return $this->annotationReader;
    }

    /** @internal The reader without the notice */
    public function annotationReader(): AnnotationReader
    {
        return $this->annotationReader;
    }

    /** @deprecated Read $context->typeResolver. Removed in GraphQLite 9. */
    public function getTypeResolver(): TypeResolver
    {
        return $this->typeResolver;
    }

    /** @deprecated Read $context->namingStrategy. Removed in GraphQLite 9. */
    public function getNamingStrategy(): NamingStrategyInterface
    {
        return $this->namingStrategy;
    }

    /** @deprecated Read $context->typeRegistry. Removed in GraphQLite 9. */
    public function getTypeRegistry(): TypeRegistry
    {
        return $this->typeRegistry;
    }

    /** @deprecated Read $context->fieldsBuilder. Removed in GraphQLite 9. */
    public function getFieldsBuilder(): FieldsBuilder
    {
        return $this->fieldsBuilder;
    }

    /** @deprecated Read $context->typeGenerator. Removed in GraphQLite 9. */
    public function getTypeGenerator(): TypeGenerator
    {
        return $this->typeGenerator;
    }

    /** @deprecated Read $context->inputTypeGenerator. Removed in GraphQLite 9. */
    public function getInputTypeGenerator(): InputTypeGenerator
    {
        return $this->inputTypeGenerator;
    }

    /** @deprecated Read $context->recursiveTypeMapper. Removed in GraphQLite 9. */
    public function getRecursiveTypeMapper(): RecursiveTypeMapperInterface
    {
        return $this->recursiveTypeMapper;
    }

    /** @deprecated Read $context->container. Removed in GraphQLite 9. */
    public function getContainer(): ContainerInterface
    {
        return $this->container;
    }

    /** @deprecated Read $context->cache. Removed in GraphQLite 9. */
    public function getCache(): CacheInterface
    {
        return $this->cache;
    }

    /** @deprecated Read $context->inputTypeValidator. Removed in GraphQLite 9. */
    public function getInputTypeValidator(): InputTypeValidatorInterface|null
    {
        return $this->inputTypeValidator;
    }

    /** @deprecated Read $context->classFinder. Removed in GraphQLite 9. */
    public function getClassFinder(): ClassFinder
    {
        return $this->classFinder;
    }

    /** @deprecated Read $context->classFinderComputedCache. Removed in GraphQLite 9. */
    public function getClassFinderComputedCache(): ClassFinderComputedCache
    {
        return $this->classFinderComputedCache;
    }

    /** @deprecated Read $context->cache. Removed in GraphQLite 9. */
    public function getClassBoundCache(): ClassBoundCache
    {
        Deprecation::once(
            'getClassBoundCache() on a factory context is deprecated and removed in GraphQLite 9. Use $context->cache.',
        );

        return $this->classBoundCache;
    }
}
