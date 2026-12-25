<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Parameters;

use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type;
use Psr\Container\ContainerInterface;
use ReflectionNamedType;
use ReflectionParameter;
use TheCodingMachine\GraphQLite\Annotations\Autowire;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Parameters\ContainerParameter;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;

use function assert;

/**
 * Maps parameters with the \@Autowire annotation to container entry based on the FQCN or the passed identifier.
 */
class ContainerParameterHandler implements ParameterMiddlewareInterface
{
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    public function mapParameter(ReflectionParameter $parameter, DocBlock $docBlock, Type|null $paramTagType, AttributeBag $attributes, ParameterHandlerInterface $next): ParameterInterface
    {
        $autowire = $attributes->get(Autowire::class);

        if ($autowire === null) {
            return $next->mapParameter($parameter, $docBlock, $paramTagType, $attributes);
        }

        $id = $autowire->getIdentifier();
        if ($id === null) {
            $type = $parameter->getType();
            if ($type === null) {
                throw MissingAutowireTypeException::create($parameter);
            }
            assert($type instanceof ReflectionNamedType);
            $id = $type->getName();
        }

        return new ContainerParameter($this->container, $id);
    }
}
