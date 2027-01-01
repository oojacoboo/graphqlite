<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives;

use Attribute;
use TheCodingMachine\GraphQLite\Directives\BehavioralFieldDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

/** Gives the field a complexity of 100 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY)]
final class Costly implements BehavioralFieldDirective
{
    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(name: 'costly');
    }

    public function applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        return $field->withComplexity(static fn (): int => 100);
    }
}
