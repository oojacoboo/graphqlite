<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Directives;

use Attribute;
use ReflectionClass;
use TheCodingMachine\GraphQLite\Directives\BehavioralInputObjectTypeDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\Types\MutableInputObjectType;

/** User replacement for the bundled `OneOf` (`@oneOf`, `builtIn: true`). */
#[Attribute(Attribute::TARGET_CLASS)]
final class CustomOneOfOverride implements BehavioralInputObjectTypeDirective
{
    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(
            name: 'oneOf',
            builtIn: true,
        );
    }

    public function applyToInputObjectType(MutableInputObjectType $type, ReflectionClass $class): MutableInputObjectType
    {
        $type->isOneOf = true;
        return $type;
    }
}
