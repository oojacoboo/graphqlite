<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives\BuiltIn;

use Attribute;
use GraphQL\Type\Definition\Directive as WebonyxDirective;
use TheCodingMachine\GraphQLite\Directives\BehavioralEnumValueDirective;
use TheCodingMachine\GraphQLite\Directives\BehavioralFieldDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Types\ExposedEnumCase;

/**
 * Binds `#[Deprecated]` to GraphQL's built-in `deprecated` directive. Putting it on a query,
 * mutation, field method/property or enum case sets that field's or value's deprecation reason,
 * which webonyx prints in the SDL as `deprecated(reason: ...)`.
 *
 * webonyx already declares the `deprecated` directive, so we don't register our own definition
 * ({@see DirectiveDefinition::$builtIn} is `true`). The existing docblock deprecation support is
 * untouched: a bare `#[Deprecated]` keeps the docblock (or `#[EnumValue(deprecationReason:)]`)
 * reason when there is one, and passing `reason:` overrides it.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY | Attribute::TARGET_CLASS_CONSTANT)]
final class Deprecated implements BehavioralFieldDirective, BehavioralEnumValueDirective
{
    public function __construct(public readonly string|null $reason = null)
    {
    }

    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(
            name: WebonyxDirective::DEPRECATED_NAME,
            builtIn: true,
        );
    }

    public function applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        // An explicit reason wins; a bare #[Deprecated] keeps an existing docblock deprecation
        // reason, falling back to webonyx's default when there's neither.
        $reason = $this->reason ?? $field->getDeprecationReason() ?? WebonyxDirective::DEFAULT_DEPRECATION_REASON;

        return $field->withDeprecationReason($reason);
    }

    public function applyToEnumValue(ExposedEnumCase $value): ExposedEnumCase
    {
        return $value->withDeprecationReason($this->reason ?? $value->deprecationReason ?? WebonyxDirective::DEFAULT_DEPRECATION_REASON);
    }
}
