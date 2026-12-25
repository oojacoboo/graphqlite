<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Language\AST\InputValueDefinitionNode;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceConstructorParameterResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceInputPropertyResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceMethodResolver;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;

/** Describes a field of an input type before it is built */
class InputFieldDescriptor extends FieldDescriptor
{
    /**
     * @param array<string, ParameterInterface> $parameters
     * @param list<string> $descriptionItems Metadata rendered as a list after the description
     */
    public function __construct(
        string $name,
        private InputType&Type $type,
        callable $resolver,
        private SourceInputPropertyResolver|SourceConstructorParameterResolver|SourceMethodResolver|ServiceResolver $originalResolver,
        array $parameters = [],
        string|null $description = null,
        MiddlewareAnnotations $middlewareAnnotations = new MiddlewareAnnotations([]),
        private bool $hasDefaultValue = false,
        private mixed $defaultValue = null,
        private bool $undefinedWhenOmitted = false,
        array $descriptionItems = [],
        private InputValueDefinitionNode|null $astNode = null,
    ) {
        parent::__construct($name, $resolver, $parameters, $description, $middlewareAnnotations, $descriptionItems);
    }

    public function getType(): InputType&Type
    {
        return $this->type;
    }

    public function withType(InputType&Type $type): static
    {
        $clone = clone $this;
        $clone->type = $type;

        return $clone;
    }

    /**
     * Returns the original callable that will be used to resolve the field.
     */
    public function getOriginalResolver(): SourceInputPropertyResolver|SourceConstructorParameterResolver|SourceMethodResolver|ServiceResolver
    {
        return $this->originalResolver;
    }

    public function hasDefaultValue(): bool
    {
        return $this->hasDefaultValue;
    }

    public function withHasDefaultValue(bool $hasDefaultValue): static
    {
        $clone = clone $this;
        $clone->hasDefaultValue = $hasDefaultValue;

        return $clone;
    }

    public function getDefaultValue(): mixed
    {
        return $this->defaultValue;
    }

    public function withDefaultValue(mixed $defaultValue): static
    {
        $clone = clone $this;
        $clone->defaultValue = $defaultValue;

        return $clone;
    }

    /** Whether an omitted field hydrates its constructor parameter or property with Undefined */
    public function isUndefinedWhenOmitted(): bool
    {
        return $this->undefinedWhenOmitted;
    }

    public function withUndefinedWhenOmitted(bool $undefinedWhenOmitted): static
    {
        $clone = clone $this;
        $clone->undefinedWhenOmitted = $undefinedWhenOmitted;

        return $clone;
    }

    /** Read from the published field by server-side code; the directives of the field are added to it */
    public function getAstNode(): InputValueDefinitionNode|null
    {
        return $this->astNode;
    }

    public function withAstNode(InputValueDefinitionNode $astNode): static
    {
        $clone = clone $this;
        $clone->astNode = $astNode;

        return $clone;
    }
}
