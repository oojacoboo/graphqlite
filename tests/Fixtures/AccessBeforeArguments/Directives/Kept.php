<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives;

use Attribute;
use Closure;
use TheCodingMachine\GraphQLite\Directives\BehavioralFieldDirective;
use TheCodingMachine\GraphQLite\Directives\BehavioralInputFieldDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

/** Keeps the first answer of the resolver and gives it to every later call */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final class Kept implements BehavioralFieldDirective, BehavioralInputFieldDirective
{
    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(name: 'kept');
    }

    public function applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        return $field->withResolver(self::keepAnswer($field->getResolver()));
    }

    public function applyToInputField(InputFieldDescriptor $field): InputFieldDescriptor
    {
        return $field->withResolver(self::keepAnswer($field->getResolver()));
    }

    private static function keepAnswer(callable $resolver): Closure
    {
        $answer = null;

        return static function (mixed ...$arguments) use ($resolver, &$answer): mixed {
            return $answer ??= $resolver(...$arguments);
        };
    }
}
