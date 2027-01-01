<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use ReflectionClass;
use TheCodingMachine\GraphQLite\Types\MutableInputObjectType;

/**
 * An {@see InputObjectTypeDirective} that also runs behavior, e.g. `@oneOf` flipping a flag on the
 * built input type. The {@see applyToInputObjectType} hooks run in declaration order.
 */
interface BehavioralInputObjectTypeDirective extends InputObjectTypeDirective
{
    /** @param ReflectionClass<object> $class The class with the `#[Input]`, or with the `#[Factory]` method */
    public function applyToInputObjectType(MutableInputObjectType $type, ReflectionClass $class): MutableInputObjectType;
}
