<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Closure;
use GraphQL\Language\AST\FieldDefinitionNode;
use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Middlewares\MagicPropertyResolver;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceMethodResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourcePropertyResolver;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;

/** Describes a query, mutation, subscription or field of an output type before it is built */
class QueryFieldDescriptor extends FieldDescriptor
{
    /**
     * @param array<string, ParameterInterface> $parameters
     * @param list<string> $descriptionItems Metadata rendered as a list after the description
     * @param (Closure(int, array<string, mixed>): int)|null $complexity
     */
    public function __construct(
        string $name,
        private OutputType&Type $type,
        callable $resolver,
        private SourcePropertyResolver|MagicPropertyResolver|SourceMethodResolver|ServiceResolver $originalResolver,
        array $parameters = [],
        string|null $description = null,
        private string|null $deprecationReason = null,
        MiddlewareAnnotations $middlewareAnnotations = new MiddlewareAnnotations([]),
        array $descriptionItems = [],
        private Closure|null $complexity = null,
        private FieldDefinitionNode|null $astNode = null,
    ) {
        parent::__construct($name, $resolver, $parameters, $description, $middlewareAnnotations, $descriptionItems);
    }

    public function getType(): OutputType&Type
    {
        return $this->type;
    }

    public function withType(OutputType&Type $type): static
    {
        $clone = clone $this;
        $clone->type = $type;

        return $clone;
    }

    /**
     * Returns the original callable that will be used to resolve the field.
     */
    public function getOriginalResolver(): SourcePropertyResolver|MagicPropertyResolver|SourceMethodResolver|ServiceResolver
    {
        return $this->originalResolver;
    }

    public function getDeprecationReason(): string|null
    {
        return $this->deprecationReason;
    }

    public function withDeprecationReason(string|null $deprecationReason): static
    {
        $clone = clone $this;
        $clone->deprecationReason = $deprecationReason;

        return $clone;
    }

    /** @return (Closure(int, array<string, mixed>): int)|null */
    public function getComplexity(): Closure|null
    {
        return $this->complexity;
    }

    /** @param Closure(int, array<string, mixed>): int $complexity Given the complexity of the child fields, and the arguments */
    public function withComplexity(Closure $complexity): static
    {
        $clone = clone $this;
        $clone->complexity = $complexity;

        return $clone;
    }

    /** Read from the published field by server-side code; the directives of the field are added to it */
    public function getAstNode(): FieldDefinitionNode|null
    {
        return $this->astNode;
    }

    public function withAstNode(FieldDefinitionNode $astNode): static
    {
        $clone = clone $this;
        $clone->astNode = $astNode;

        return $clone;
    }
}
