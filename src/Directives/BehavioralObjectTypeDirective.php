<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use ReflectionClass;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/**
 * An {@see ObjectTypeDirective} that also runs behavior: it gets the built type and returns the one to
 * use. The {@see applyToObjectType} hooks run in declaration order.
 */
interface BehavioralObjectTypeDirective extends ObjectTypeDirective
{
    /** @param ReflectionClass<object> $class The class with the `#[Type]` */
    public function applyToObjectType(MutableObjectType $type, ReflectionClass $class): MutableObjectType;
}
