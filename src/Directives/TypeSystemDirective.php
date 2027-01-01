<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

/**
 * A directive that annotates the schema, as opposed to an executable one used in client queries
 *
 * A directive class implements one or more of the six family interfaces ({@see FieldDirective},
 * {@see InputFieldDirective}, {@see ObjectTypeDirective}, {@see InputObjectTypeDirective},
 * {@see EnumTypeDirective}, {@see EnumValueDirective}), which extend this one. They decide where it can be used.
 */
interface TypeSystemDirective
{
    public static function definition(): DirectiveDefinition;
}
