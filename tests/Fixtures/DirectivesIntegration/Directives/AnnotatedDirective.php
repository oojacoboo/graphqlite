<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DirectivesIntegration\Directives;

use Attribute;
use TheCodingMachine\GraphQLite\Directives\BehavioralEnumValueDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\Types\ExposedEnumCase;

#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final class AnnotatedDirective implements BehavioralEnumValueDirective
{
    public function __construct(public readonly string $text)
    {
    }

    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(
            name: 'annotated',
        );
    }

    public function applyToEnumValue(ExposedEnumCase $value): ExposedEnumCase
    {
        return $value->withDescription($this->text);
    }
}
