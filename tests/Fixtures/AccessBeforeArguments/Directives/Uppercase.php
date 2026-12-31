<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives;

use Attribute;
use TheCodingMachine\GraphQLite\Directives\BehavioralFieldDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

use function strtoupper;

/** Wraps the resolver of the field, outside its access checks */
#[Attribute(Attribute::TARGET_METHOD)]
final class Uppercase implements BehavioralFieldDirective
{
    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(name: 'uppercase');
    }

    public function applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        $resolver = $field->getResolver();

        return $field->withResolver(static fn (mixed ...$arguments): string => strtoupper($resolver(...$arguments)));
    }
}
