<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use Attribute;
use GraphQL\Type\Definition\Directive as WebonyxDirective;
use ReflectionClass;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;

use function array_column;
use function array_diff;
use function array_keys;
use function array_values;

/**
 * Validates a directive class when it is registered
 *
 * @internal
 */
final class DirectiveValidator
{
    /** @param class-string<TypeSystemDirective> $directiveClass */
    public static function validate(string $directiveClass, DirectiveDefinition $definition): void
    {
        if (AttributeReader::first(new ReflectionClass($directiveClass), Attribute::class) === null) {
            throw InvalidDirectiveException::notAttribute($directiveClass);
        }

        $locations = array_column(DirectiveLocation::of($directiveClass), 'value');
        if ($locations === []) {
            throw InvalidDirectiveException::noFamily($directiveClass);
        }

        if (! $definition->builtIn) {
            return;
        }

        $webonyxDirectives = WebonyxDirective::builtInDirectives();
        $webonyxDirective = $webonyxDirectives[$definition->name] ?? null;
        if ($webonyxDirective === null) {
            throw InvalidDirectiveException::unknownBuiltIn($directiveClass, $definition->name, array_keys($webonyxDirectives));
        }

        $undefinedLocations = array_values(array_diff($locations, $webonyxDirective->locations));
        if ($undefinedLocations !== []) {
            throw InvalidDirectiveException::locationsOutsideBuiltIn($directiveClass, $definition->name, $undefinedLocations, $webonyxDirective->locations);
        }
    }
}
