<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid;

use Attribute;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\Directives\TypeSystemDirective;

/** Implements no family interface, so it has no location; refused when it is registered. */
#[Attribute(Attribute::TARGET_CLASS)]
final class NoFamilyDirective implements TypeSystemDirective
{
    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(
            name: 'noFamily',
        );
    }
}
