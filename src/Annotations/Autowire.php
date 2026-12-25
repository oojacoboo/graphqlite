<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;

use function class_alias;

/**
 * Use this attribute to autowire a service from the container into a given parameter of a field/query/mutation.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
class Autowire
{
    public function __construct(private readonly string|null $identifier = null)
    {
    }

    public function getIdentifier(): string|null
    {
        return $this->identifier;
    }
}

class_alias(Autowire::class, 'TheCodingMachine\GraphQLite\Attributes\Autowire');
