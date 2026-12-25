<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;

/**
 * What the descriptors of an output field and an input field share
 *
 * A middleware returns the descriptor it is given, or a copy changed with the with*() methods.
 */
abstract class FieldDescriptor
{
    /** @var callable */
    private $resolver;

    /**
     * @param array<string, ParameterInterface> $parameters
     * @param list<string> $descriptionItems Metadata rendered as a list after the description
     */
    public function __construct(
        private string $name,
        callable $resolver,
        private array $parameters,
        private string|null $description,
        private MiddlewareAnnotations $middlewareAnnotations,
        private array $descriptionItems,
    ) {
        $this->resolver = $resolver;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function withName(string $name): static
    {
        $clone = clone $this;
        $clone->name = $name;

        return $clone;
    }

    /** @return array<string, ParameterInterface> */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /** @param array<string, ParameterInterface> $parameters */
    public function withParameters(array $parameters): static
    {
        $clone = clone $this;
        $clone->parameters = $parameters;

        return $clone;
    }

    /**
     * Returns the callable that will be used to evaluate the field. This callable might have been modified to wrap
     * the original callable.
     */
    public function getResolver(): callable
    {
        return $this->resolver;
    }

    public function withResolver(callable $resolver): static
    {
        $clone = clone $this;
        $clone->resolver = $resolver;

        return $clone;
    }

    public function getDescription(): string|null
    {
        return $this->description;
    }

    public function withDescription(string|null $description): static
    {
        $clone = clone $this;
        $clone->description = $description;

        return $clone;
    }

    /** @return list<string> */
    public function getDescriptionItems(): array
    {
        return $this->descriptionItems;
    }

    /**
     * Appends a metadata item, rendered as a Markdown list after the description
     *
     * Items keep the order they were added in and survive {@see withDescription()}.
     */
    public function withAddedDescriptionItem(string $item): static
    {
        $clone = clone $this;
        $clone->descriptionItems[] = $item;

        return $clone;
    }

    /** The attributes of the field, with or without a library interface */
    public function getAttributes(): AttributeBag
    {
        return $this->middlewareAnnotations;
    }

    /** @deprecated Use {@see getAttributes()}. Removed in GraphQLite 9. */
    public function getMiddlewareAnnotations(): MiddlewareAnnotations
    {
        return $this->middlewareAnnotations;
    }

    /** @deprecated In GraphQLite 9 withAttributes() replaces it. */
    public function withMiddlewareAnnotations(MiddlewareAnnotations $middlewareAnnotations): static
    {
        $clone = clone $this;
        $clone->middlewareAnnotations = $middlewareAnnotations;

        return $clone;
    }
}
