<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use function array_filter;
use function array_values;
use function is_a;

/**
 * The locations GraphQLite can apply a directive on, in the order a definition publishes them
 *
 * The values are the names in the GraphQL specification, which webonyx uses too.
 */
enum DirectiveLocation: string
{
    case FIELD_DEFINITION = 'FIELD_DEFINITION';
    case INPUT_FIELD_DEFINITION = 'INPUT_FIELD_DEFINITION';
    case OBJECT = 'OBJECT';
    case INPUT_OBJECT = 'INPUT_OBJECT';
    case ENUM = 'ENUM';
    case ENUM_VALUE = 'ENUM_VALUE';

    /** @return class-string<TypeSystemDirective> The interface a directive implements to be used here */
    public function family(): string
    {
        return match ($this) {
            self::FIELD_DEFINITION => FieldDirective::class,
            self::INPUT_FIELD_DEFINITION => InputFieldDirective::class,
            self::OBJECT => ObjectTypeDirective::class,
            self::INPUT_OBJECT => InputObjectTypeDirective::class,
            self::ENUM => EnumTypeDirective::class,
            self::ENUM_VALUE => EnumValueDirective::class,
        };
    }

    /**
     * The locations of a directive class, from the interfaces it implements
     *
     * @param class-string $directiveClass
     *
     * @return list<self>
     */
    public static function of(string $directiveClass): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $location): bool => is_a($directiveClass, $location->family(), true),
        ));
    }
}
