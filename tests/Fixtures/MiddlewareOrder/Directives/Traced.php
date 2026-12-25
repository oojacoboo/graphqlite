<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Directives;

use Attribute;
use ReflectionClass;
use TheCodingMachine\GraphQLite\Directives\BehavioralFieldDirective;
use TheCodingMachine\GraphQLite\Directives\BehavioralInputFieldDirective;
use TheCodingMachine\GraphQLite\Directives\BehavioralInputObjectTypeDirective;
use TheCodingMachine\GraphQLite\Directives\BehavioralObjectTypeDirective;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder\Trace;
use TheCodingMachine\GraphQLite\Types\MutableInputObjectType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final class Traced implements BehavioralFieldDirective, BehavioralInputFieldDirective, BehavioralObjectTypeDirective, BehavioralInputObjectTypeDirective
{
    public function __construct(public readonly string $name)
    {
    }

    public static function definition(): DirectiveDefinition
    {
        return new DirectiveDefinition(name: 'traced');
    }

    public function applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        return $field
            ->withAddedDescriptionItem('directive ' . $this->name)
            ->withResolver(Trace::wrap('directive ' . $this->name, $field->getResolver()));
    }

    public function applyToInputField(InputFieldDescriptor $field): InputFieldDescriptor
    {
        return $field
            ->withAddedDescriptionItem('directive ' . $this->name)
            ->withResolver(Trace::wrap('directive ' . $this->name, $field->getResolver()));
    }

    public function applyToObjectType(MutableObjectType $type, ReflectionClass $class): MutableObjectType
    {
        $type->description .= ', ' . $this->name;

        return $type;
    }

    public function applyToInputObjectType(MutableInputObjectType $type, ReflectionClass $class): MutableInputObjectType
    {
        $type->description .= ', ' . $this->name;

        return $type;
    }
}
