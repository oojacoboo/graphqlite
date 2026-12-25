<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\OutputType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Middlewares\MagicPropertyResolver;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceMethodResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourcePropertyResolver;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use TheCodingMachine\GraphQLite\Utils\Cloneable;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

/**
 * A class that describes a field to be created.
 * To contains getters and setters to alter the field behaviour.
 * It is meant to be passed from middleware to middleware.
 */
class QueryFieldDescriptor
{
    use Cloneable;

    /**
     * @param array<string, ParameterInterface> $parameters
     * @param callable $resolver
     * @param bool $injectSource Whether we should inject the source as the first parameter or not. Removed in GraphQLite 9; pass the
     *     arguments after $parameters by name
     * @param list<string> $descriptionItems Metadata rendered as a list after the description
     */
    public function __construct(
        private readonly string $name,
        private readonly OutputType&Type $type,
        private readonly mixed $resolver,
        private readonly SourcePropertyResolver|MagicPropertyResolver|SourceMethodResolver|ServiceResolver $originalResolver,
        private readonly array $parameters = [],
        private readonly bool $injectSource = false,
        private readonly string|null $description = null,
        private readonly string|null $deprecationReason = null,
        private readonly MiddlewareAnnotations $middlewareAnnotations = new MiddlewareAnnotations([]),
        private readonly array $descriptionItems = [],
    )
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function withName(string $name): self
    {
        return $this->with(name: $name);
    }

    public function getType(): OutputType&Type
    {
        return $this->type;
    }

    public function withType(OutputType&Type $type): self
    {
        return $this->with(type: $type);
    }

    /** @return array<string, ParameterInterface> */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /** @param array<string, ParameterInterface> $parameters */
    public function withParameters(array $parameters): self
    {
        return $this->with(parameters: $parameters);
    }

    /** @deprecated In GraphQLite 9 passesSource() on the original resolver replaces it. */
    public function isInjectSource(): bool
    {
        return $this->injectSource;
    }

    /** @deprecated In GraphQLite 9 it follows from the original resolver, and this method is removed. */
    public function withInjectSource(bool $injectSource): self
    {
        return $this->with(injectSource: $injectSource);
    }

    public function getDescription(): string|null
    {
        return $this->description;
    }

    public function withDescription(string|null $description): self
    {
        return $this->with(description: $description);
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
    public function withAddedDescriptionItem(string $item): self
    {
        return $this->with(descriptionItems: [...$this->descriptionItems, $item]);
    }

    /**
     * Appends raw text to the description, on a new line
     *
     * @deprecated Use {@see withAddedDescriptionItem()}, which renders metadata as a list after the description.
     *     Removed in GraphQLite 9.
     */
    public function withAddedDescriptionLines(string $description): self
    {
        Deprecation::once(
            'QueryFieldDescriptor::withAddedDescriptionLines() is deprecated; use withAddedDescriptionItem() instead. '
            . 'Removed in GraphQLite 9.',
        );

        if (! $this->description) {
            return $this->withDescription($description);
        }

        return $this->withDescription($this->description . "\n" . $description);
    }

    public function getDeprecationReason(): string|null
    {
        return $this->deprecationReason;
    }

    public function withDeprecationReason(string|null $deprecationReason): self
    {
        return $this->with(deprecationReason: $deprecationReason);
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
    public function withMiddlewareAnnotations(MiddlewareAnnotations $middlewareAnnotations): self
    {
        return $this->with(middlewareAnnotations: $middlewareAnnotations);
    }

    /**
     * Returns the original callable that will be used to resolve the field.
     */
    public function getOriginalResolver(): SourcePropertyResolver|MagicPropertyResolver|SourceMethodResolver|ServiceResolver
    {
        return $this->originalResolver;
    }

    /**
     * Returns the callable that will be used to evaluate the field. This callable might have been modified to wrap
     * the original callable.
     */
    public function getResolver(): callable
    {
        return $this->resolver;
    }

    public function withResolver(callable $resolver): self
    {
        return $this->with(resolver: $resolver);
    }
}
