<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Parameters;

use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type;
use ReflectionParameter;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;

/**
 * An implementation may type the fourth argument as {@see \TheCodingMachine\GraphQLite\Attributes\AttributeBag}, which
 * ParameterAnnotations extends and which is its type in GraphQLite 9.
 */
interface ParameterHandlerInterface
{
    public function mapParameter(ReflectionParameter $parameter, DocBlock $docBlock, Type|null $paramTagType, ParameterAnnotations $parameterAnnotations): ParameterInterface;
}
