<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Mappers\Parameters;

use phpDocumentor\Reflection\DocBlock;
use phpDocumentor\Reflection\Type;
use ReflectionParameter;
use TheCodingMachine\GraphQLite\Annotations\InjectUser;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Parameters\InjectUserParameter;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;

/**
 * Maps the current user to a parameter targetted by the \@InjectUser annotation.
 */
class InjectUserParameterHandler implements ParameterMiddlewareInterface
{
    public function __construct(private readonly AuthenticationServiceInterface $authenticationService)
    {
    }

    public function mapParameter(ReflectionParameter $parameter, DocBlock $docBlock, Type|null $paramTagType, AttributeBag $attributes, ParameterHandlerInterface $next): ParameterInterface
    {
        $injectUser = $attributes->get(InjectUser::class);

        if ($injectUser === null) {
            return $next->mapParameter($parameter, $docBlock, $paramTagType, $attributes);
        }

        // Now we need to know if authentication is optional. If type isn't nullable we'll assume the user
        // is required for that parameter. If type is missing, it's also assumed optional.
        $optional = $parameter->getType()?->allowsNull() ?? true;

        return new InjectUserParameter($this->authenticationService, $optional);
    }
}
