<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DirectivesIntegration\Directives;

use Attribute;
use TheCodingMachine\GraphQLite\Directives\BehavioralFieldDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

use function is_string;
use function strtoupper;

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY)]
final class UppercaseDirective implements BehavioralFieldDirective
{
    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(
            name: 'uppercase',
        );
    }

    public function applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        $resolver = $field->getResolver();

        return $field->withResolver(static function (...$args) use ($resolver): mixed {
            $value = $resolver(...$args);
            return is_string($value) ? strtoupper($value) : $value;
        });
    }
}
