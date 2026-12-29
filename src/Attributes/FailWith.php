<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
final class FailWith
{
    /** @param mixed $value Returned when the right is not enforced */
    public function __construct(private readonly mixed $value)
    {
    }

    /**
     * Returns the default value to use if the right is not enforced.
     */
    public function getValue(): mixed
    {
        return $this->value;
    }
}
