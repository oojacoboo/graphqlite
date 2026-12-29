<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

/**
 * Use this attribute to force using a specific input type for an input argument.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class UseInputType
{
    public function __construct(private readonly string $inputType)
    {
    }

    public function getInputType(): string
    {
        return $this->inputType;
    }
}
