<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;
use TheCodingMachine\GraphQLite\Cache\ClassBoundCache;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperInterface;
use TheCodingMachine\GraphQLite\Types\InputTypeValidatorInterface;
use TheCodingMachine\GraphQLite\Types\TypeResolver;

/**
 * The services SchemaFactory makes for one schema, given to every factory
 *
 * A root type mapper factory may keep them but not use them in create(): the chain it is part of is not closed yet.
 */
final readonly class FactoryContext
{
    public function __construct(
        public AnnotationReader $annotationReader,
        public TypeResolver $typeResolver,
        public NamingStrategyInterface $namingStrategy,
        public TypeRegistry $typeRegistry,
        public RecursiveTypeMapperInterface $recursiveTypeMapper,
        public RootTypeMapperInterface $rootTypeMapper,
        public FieldsBuilder $fieldsBuilder,
        public TypeGenerator $typeGenerator,
        public InputTypeGenerator $inputTypeGenerator,
        public InputTypeUtils $inputTypeUtils,
        public InputTypeValidatorInterface|null $inputTypeValidator,
        public ContainerInterface $container,
        public CacheInterface $cache,
        public ClassFinder $classFinder,
        public ClassFinderComputedCache $classFinderComputedCache,
        public ClassBoundCache $classBoundCache,
    ) {
    }
}
