<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use ReflectionClass;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Types\MutableInputObjectType;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;

/**
 * Runs the hooks of the directives on an element in declared order, and records all its directives on its AST node
 *
 * @internal
 */
final class DirectiveApplier implements FieldMiddlewareInterface, InputFieldMiddlewareInterface
{
    public function __construct(
        private readonly DirectiveRegistry $registry,
        private readonly DirectiveAstBuilder $astBuilder,
    ) {
    }

    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
    {
        $directives = $field->getAttributes()->all(FieldDirective::class);
        foreach ($directives as $directive) {
            $field = $directive instanceof BehavioralFieldDirective ? $directive->applyToField($field) : $field;
            if ($field === null) {
                return null;
            }
        }

        if ($directives === []) {
            return $field;
        }

        return $field->withAstNode(DirectiveAstBuilder::buildFieldDefinitionNode(
            $field->getName(),
            $this->astBuilder->buildDirectiveNodes($directives),
            $field->getAstNode(),
        ));
    }

    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null
    {
        $directives = $field->getAttributes()->all(InputFieldDirective::class);
        foreach ($directives as $directive) {
            $field = $directive instanceof BehavioralInputFieldDirective ? $directive->applyToInputField($field) : $field;
            if ($field === null) {
                return null;
            }
        }

        if ($directives === []) {
            return $field;
        }

        return $field->withAstNode(DirectiveAstBuilder::buildInputValueDefinitionNode(
            $field->getName(),
            $this->astBuilder->buildDirectiveNodes($directives),
            $field->getAstNode(),
        ));
    }

    /** @param ReflectionClass<object> $class */
    public function applyToObjectType(MutableObjectType $type, ReflectionClass $class): MutableObjectType
    {
        $directives = $this->registry->directivesOn($class, ObjectTypeDirective::class);
        foreach ($directives as $directive) {
            $type = $directive instanceof BehavioralObjectTypeDirective ? $directive->applyToObjectType($type, $class) : $type;
        }

        if ($directives !== []) {
            $type->astNode = DirectiveAstBuilder::buildObjectTypeDefinitionNode(
                $type->name,
                $this->astBuilder->buildDirectiveNodes($directives),
            );
        }

        return $type;
    }

    /** @param ReflectionClass<object> $class */
    public function applyToInputObjectType(MutableInputObjectType $type, ReflectionClass $class): MutableInputObjectType
    {
        $directives = $this->registry->directivesOn($class, InputObjectTypeDirective::class);
        foreach ($directives as $directive) {
            $type = $directive instanceof BehavioralInputObjectTypeDirective ? $directive->applyToInputObjectType($type, $class) : $type;
        }

        if ($directives !== []) {
            $type->astNode = DirectiveAstBuilder::buildInputObjectTypeDefinitionNode(
                $type->name,
                $this->astBuilder->buildDirectiveNodes($directives),
            );
        }

        return $type;
    }
}
