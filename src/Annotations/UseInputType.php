<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;

use function class_alias;

/**
 * Use this attribute to force using a specific input type for an input argument.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
class UseInputType
{
    public function __construct(private readonly string $inputType)
    {
    }

    public function getInputType(): string
    {
        return $this->inputType;
    }
}

class_alias(UseInputType::class, 'TheCodingMachine\GraphQLite\Attributes\UseInputType');
