<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives\Exceptions;

use TheCodingMachine\GraphQLite\Directives\DirectiveLocation;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;

use function array_map;
use function implode;
use function sprintf;

/**
 * Thrown at schema build time when a directive declaration is invalid, or when a directive is
 * applied somewhere it isn't allowed: e.g. a class with no location, an unsupported argument type, a
 * name clash, or `#[OneOf]` on a `#[Type]`.
 */
final class InvalidDirectiveException extends GraphQLRuntimeException
{
    /**
     * A directive was applied at a location its interfaces don't cover, e.g. `#[OneOf]` on a `#[Type]`.
     *
     * @param list<string> $declaredLocations
     */
    public static function notUsableAtLocation(string $directiveClass, string $attemptedLocation, array $declaredLocations): self
    {
        return new self(sprintf(
            'Directive "%s" cannot be used on %s; it is declared for %s.',
            $directiveClass,
            $attemptedLocation,
            $declaredLocations === [] ? 'no locations' : implode(', ', $declaredLocations),
        ));
    }

    /** A directive that implements only {@see TypeSystemDirective} has no location. */
    public static function noFamily(string $directiveClass): self
    {
        return new self(sprintf(
            'Directive "%s" implements none of the interfaces that say where a directive is used, so it could never be applied. ' .
            'Implement at least one of %s.',
            $directiveClass,
            implode(', ', array_map(static fn (DirectiveLocation $location): string => $location->family(), DirectiveLocation::cases())),
        ));
    }

    /** @param list<string> $builtInNames */
    public static function unknownBuiltIn(string $directiveClass, string $name, array $builtInNames): self
    {
        return new self(sprintf(
            'Directive "%s" sets builtIn: true, but webonyx/graphql-php defines no "@%s" directive (it defines @%s). ' .
            'Remove builtIn: true to declare a custom directive.',
            $directiveClass,
            $name,
            implode(', @', $builtInNames),
        ));
    }

    /**
     * A `builtIn: true` directive implements an interface for a location that webonyx's definition of it doesn't list.
     *
     * @param list<string> $undefinedLocations
     * @param array<string> $webonyxLocations
     */
    public static function locationsOutsideBuiltIn(string $directiveClass, string $name, array $undefinedLocations, array $webonyxLocations): self
    {
        return new self(sprintf(
            'Directive "%s" declares %s, but webonyx/graphql-php defines "@%s" only on %s. ' .
            'Remove the interfaces the other locations follow from.',
            $directiveClass,
            implode(', ', $undefinedLocations),
            $name,
            implode(', ', $webonyxLocations),
        ));
    }

    public static function notAttribute(string $directiveClass): self
    {
        return new self(sprintf(
            'Directive "%s" must declare a #[Attribute(...)] declaration so it can be applied to PHP code.',
            $directiveClass,
        ));
    }

    public static function unsupportedArgumentType(string $directiveClass, string $parameterName, string $reason): self
    {
        return new self(sprintf(
            'Directive "%s" constructor parameter "$%s" cannot be mapped to a GraphQL input type: %s. ' .
            'Supported types are string, int, float and bool (optionally nullable).',
            $directiveClass,
            $parameterName,
            $reason,
        ));
    }

    public static function duplicateName(string $name, string $existingClass, string $newClass): self
    {
        return new self(sprintf(
            'Two directives declare the GraphQL name "@%s": %s and %s. Directive names must be unique.',
            $name,
            $existingClass,
            $newClass,
        ));
    }

    public static function reservedName(string $name, string $directiveClass): self
    {
        return new self(sprintf(
            'Directive "%s" declares the name "@%s", which is reserved for a built-in directive. Pick a different name, or set builtIn: true on its definition to intentionally override the built-in.',
            $directiveClass,
            $name,
        ));
    }

    /** The name of a webonyx directive GraphQLite has no location to apply, so it can't be overridden either. */
    public static function reservedWebonyxName(string $name, string $directiveClass): self
    {
        return new self(sprintf(
            'Directive "%s" declares the name "@%s", which is reserved for a webonyx/graphql-php built-in directive. Pick a different name.',
            $directiveClass,
            $name,
        ));
    }

    /** Renaming would desync the enum mapper's caches; `#[Type(name:)]` is the way to name an enum. */
    public static function renamedEnumType(string $directiveClass, string $originalName, string $newName): self
    {
        return new self(sprintf(
            'Directive "%s" renamed enum type "%s" to "%s" in applyToEnumType(). Enum directives cannot rename the type; use #[Type(name: ...)] instead.',
            $directiveClass,
            $originalName,
            $newName,
        ));
    }

    public static function changedEnumCase(string $directiveClass, string $originalCase, string $returnedCase): self
    {
        return new self(sprintf(
            'Directive "%s" returned case %s from applyToEnumValue() for case %s. Return the same case, changed only through withDescription() or withDeprecationReason().',
            $directiveClass,
            $returnedCase,
            $originalCase,
        ));
    }
}
