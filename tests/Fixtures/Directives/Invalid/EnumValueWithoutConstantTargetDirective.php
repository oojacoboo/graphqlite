<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid;

use Attribute;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\Directives\EnumValueDirective;

/** An EnumValueDirective whose attribute targets only classes; PHP refuses it on an enum case. */
#[Attribute(Attribute::TARGET_CLASS)]
final class EnumValueWithoutConstantTargetDirective implements EnumValueDirective
{
    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(
            name: 'enumValueWithoutConstantTarget',
        );
    }
}
