<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use TheCodingMachine\GraphQLite\Utils\Deprecation;

/**
 * GraphQL directive locations from the spec, both type-system and executable.
 *
 * Only FIELD_DEFINITION, INPUT_FIELD_DEFINITION, OBJECT, INPUT_OBJECT, ENUM and ENUM_VALUE have
 * apply hooks so far; a custom directive declaring any other location is refused when it's
 * registered. Backing values match the spec strings, so they line up with webonyx's location
 * strings without conversion.
 */
enum DirectiveLocation: string
{
    // Executable locations
    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::QUERY}. Removed in GraphQLite 9. */
    case QUERY = 'QUERY';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::MUTATION}. Removed in GraphQLite 9. */
    case MUTATION = 'MUTATION';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::SUBSCRIPTION}. Removed in GraphQLite 9. */
    case SUBSCRIPTION = 'SUBSCRIPTION';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::FIELD}. Removed in GraphQLite 9. */
    case FIELD = 'FIELD';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::FRAGMENT_DEFINITION}. Removed in GraphQLite 9. */
    case FRAGMENT_DEFINITION = 'FRAGMENT_DEFINITION';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::FRAGMENT_SPREAD}. Removed in GraphQLite 9. */
    case FRAGMENT_SPREAD = 'FRAGMENT_SPREAD';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::INLINE_FRAGMENT}. Removed in GraphQLite 9. */
    case INLINE_FRAGMENT = 'INLINE_FRAGMENT';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::VARIABLE_DEFINITION}. Removed in GraphQLite 9. */
    case VARIABLE_DEFINITION = 'VARIABLE_DEFINITION';

    // Type-system locations
    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::SCHEMA}. Removed in GraphQLite 9. */
    case SCHEMA = 'SCHEMA';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::SCALAR}. Removed in GraphQLite 9. */
    case SCALAR = 'SCALAR';
    case OBJECT = 'OBJECT';
    case FIELD_DEFINITION = 'FIELD_DEFINITION';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::ARGUMENT_DEFINITION}. Removed in GraphQLite 9. */
    case ARGUMENT_DEFINITION = 'ARGUMENT_DEFINITION';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::IFACE}. Removed in GraphQLite 9. */
    case INTERFACE = 'INTERFACE';

    /** @deprecated Use {@see \GraphQL\Language\DirectiveLocation::UNION}. Removed in GraphQLite 9. */
    case UNION = 'UNION';
    case ENUM = 'ENUM';
    case ENUM_VALUE = 'ENUM_VALUE';
    case INPUT_OBJECT = 'INPUT_OBJECT';
    case INPUT_FIELD_DEFINITION = 'INPUT_FIELD_DEFINITION';

    /** @deprecated In GraphQLite 9 every location left in the enum is a type-system one, and this method is removed. */
    public function isExecutable(): bool
    {
        return match ($this) {
            self::QUERY, self::MUTATION, self::SUBSCRIPTION, self::FIELD,
            self::FRAGMENT_DEFINITION, self::FRAGMENT_SPREAD, self::INLINE_FRAGMENT,
            self::VARIABLE_DEFINITION => true,
            default => false,
        };
    }

    /** @deprecated In GraphQLite 9 every location left in the enum is one, and this method is removed. */
    public function isTypeSystem(): bool
    {
        Deprecation::removed('DirectiveLocation::isTypeSystem()');

        return ! $this->isExecutable();
    }
}
