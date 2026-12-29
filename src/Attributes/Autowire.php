<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

/**
 * Use this attribute to autowire a service from the container into a given parameter of a field/query/mutation.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class Autowire
{
    public function __construct(private readonly string|null $identifier = null)
    {
    }

    public function getIdentifier(): string|null
    {
        return $this->identifier;
    }
}
