<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers;

use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\InputTypeUtils;

/**
 * A type mapper that is passed the list of classes that it must scan.
 */
final class StaticClassListTypeMapperFactory implements TypeMapperFactoryInterface
{
    /**
     * StaticClassListTypeMapperFactory constructor.
     *
     * @param list<class-string> $classList The list of classes to be scanned.
     */
    public function __construct(
        private array $classList,
    ) {
    }

    public function create(FactoryContext $context): TypeMapperInterface
    {
        $annotationReader = new AnnotationReader();
        $inputTypeUtils = new InputTypeUtils($annotationReader, $context->namingStrategy);

        return new ClassFinderTypeMapper(
            new StaticClassFinder($this->classList),
            $context->typeGenerator,
            $context->inputTypeGenerator,
            $inputTypeUtils,
            $context->container,
            $annotationReader,
            $context->namingStrategy,
            $context->recursiveTypeMapper,
            $context->classFinderComputedCache,
        );
    }
}
