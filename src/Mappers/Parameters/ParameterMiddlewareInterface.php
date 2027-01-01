<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Parameters;

use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type;
use ReflectionParameter;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;

/** Processes a parameter for a given query/mutation/field/factory. */
interface ParameterMiddlewareInterface
{
    public function mapParameter(ReflectionParameter $parameter, DocBlock $docBlock, Type|null $paramTagType, AttributeBag $attributes, ParameterHandlerInterface $next): ParameterInterface;
}
