<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag;

use GraphQL\Type\Definition\ResolveInfo;
use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type;
use ReflectionParameter;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ParameterHandlerInterface;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ParameterMiddlewareInterface;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;

/** Types its fourth argument as GraphQLite 9 does. */
class FixedMiddleware implements ParameterMiddlewareInterface
{
    public function mapParameter(ReflectionParameter $parameter, DocBlock $docBlock, Type|null $paramTagType, AttributeBag $attributes, ParameterHandlerInterface $next): ParameterInterface
    {
        $fixed = $attributes->get(Fixed::class);
        if ($fixed === null) {
            return $next->mapParameter($parameter, $docBlock, $paramTagType, $attributes);
        }

        return new class ($fixed->value) implements ParameterInterface {
            public function __construct(private readonly string $value)
            {
            }

            public function resolve(object|null $source, array $args, mixed $context, ResolveInfo $info): string
            {
                return $this->value;
            }
        };
    }
}
