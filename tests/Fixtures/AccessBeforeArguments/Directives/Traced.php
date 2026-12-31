<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives;

use Attribute;
use TheCodingMachine\GraphQLite\Directives\BehavioralInputFieldDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Calls;

/** Notes that it ran before it calls the resolver of the input field */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class Traced implements BehavioralInputFieldDirective
{
    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(name: 'traced');
    }

    public function applyToInputField(InputFieldDescriptor $field): InputFieldDescriptor
    {
        $resolver = $field->getResolver();

        return $field->withResolver(static function (mixed ...$arguments) use ($resolver): mixed {
            Calls::$names[] = 'directive';

            return $resolver(...$arguments);
        });
    }
}
