<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;
use BadMethodCallException;

use function array_keys;
use function class_alias;
use function func_num_args;
use function is_array;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
class FailWith
{
    /** @param mixed $value Returned when the right is not enforced */
    public function __construct(private readonly mixed $value)
    {
        // Version 8 read the fallback from this key or from the argument after the array; the array itself would be the answer
        if (is_array($value) && (array_keys($value) === ['value'] || func_num_args() > 1)) {
            throw new BadMethodCallException('#[FailWith] takes the value itself: write #[FailWith(null)], not #[FailWith([\'value\' => null])].');
        }
    }

    /**
     * Returns the default value to use if the right is not enforced.
     */
    public function getValue(): mixed
    {
        return $this->value;
    }
}

class_alias(FailWith::class, 'TheCodingMachine\GraphQLite\Annotations\FailWith');
