<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives;

use Attribute;
use TheCodingMachine\GraphQLite\Directives\BehavioralFieldDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Calls;

use function strtoupper;

/** Notes that it ran and changes what the resolver of the field answers */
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

        return $field->withResolver(static function (mixed ...$arguments) use ($resolver): string {
            Calls::$names[] = 'directive';

            return strtoupper($resolver(...$arguments));
        });
    }
}
