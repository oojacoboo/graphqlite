<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function sprintf;

/**
 * Metadata for a directive: its name and an optional description. Returned by
 * {@see DirectiveInterface::definition()}. The locations follow from the interfaces the directive class
 * implements, and repeatability from its `#[Attribute]` flags (see {@see DirectiveResolver}).
 *
 * Argument types aren't listed here; they're read from the directive class's constructor when it's
 * registered.
 *
 * Set {@see $builtIn} to true when the attribute binds behavior to a directive webonyx already
 * defines (`@oneOf`, `@deprecated`, ...). Those still run their apply hook, but we don't register a
 * second definition for them since webonyx already declares them on the schema.
 */
final class DirectiveDefinition
{
    /**
     * @param list<DirectiveLocation> $locations Deprecated: leave it out, and name the arguments after it. Removed in
     * GraphQLite 9.
     */
    public function __construct(
        public readonly string $name,
        public readonly array $locations = [],
        public readonly string|null $description = null,
        public readonly bool $builtIn = false,
    ) {
        if ($locations === []) {
            return;
        }

        Deprecation::once(sprintf(
            'Passing locations to the DirectiveDefinition of "@%s" is deprecated and refused in GraphQLite 9. Leave it out '
            . '(name description: and builtIn: if you pass them); the locations follow from the interfaces the class implements.',
            $name,
        ));
    }
}
