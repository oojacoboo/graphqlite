<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;

use function class_alias;

/**
 * Methods with this attribute are decorating an input type when the input type is resolved.
 * This is meant to be used only when the input type is provided by a third-party library and you want to modify it.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Decorate
{
    public function __construct(private readonly string $inputTypeName)
    {
    }

    public function getInputTypeName(): string
    {
        return $this->inputTypeName;
    }
}

class_alias(Decorate::class, 'TheCodingMachine\GraphQLite\Attributes\Decorate');
