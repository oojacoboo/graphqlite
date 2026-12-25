<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Parameters;

use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type;
use ReflectionParameter;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;

/** Processes a parameter for a given query/mutation/field/factory. */
interface ParameterMiddlewareInterface
{
    /**
     * An implementation may type the fourth argument as {@see \TheCodingMachine\GraphQLite\Attributes\AttributeBag}, which
     * ParameterAnnotations extends and which is its type in GraphQLite 9.
     *
     * @param ParameterAnnotations $parameterAnnotations What $next takes, also when an implementation uses the wider type
     */
    public function mapParameter(ReflectionParameter $parameter, DocBlock $docBlock, Type|null $paramTagType, ParameterAnnotations $parameterAnnotations, ParameterHandlerInterface $next): ParameterInterface;
}
