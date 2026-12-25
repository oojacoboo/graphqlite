<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceConstructorParameterResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceInputPropertyResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceMethodResolver;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use TheCodingMachine\GraphQLite\Utils\Cloneable;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

/**
 * A class that describes a field to be created.
 * To contains getters and setters to alter the field behaviour.
 * It is meant to be passed from middleware to middleware.
 */
class InputFieldDescriptor
{
    use Cloneable;

    /**
     * @param array<string, ParameterInterface> $parameters
     * @param callable $resolver
     * @param bool $injectSource Whether we should inject the source as the first parameter or not. Removed in GraphQLite 9.
     * @param bool $forConstructorHydration Removed in GraphQLite 9, where it follows from $originalResolver
     * @param list<string> $descriptionItems Metadata rendered as a list after the description
     * @param bool $isUpdate Removed in GraphQLite 9; pass $hasDefaultValue and the arguments after it by name
     */
    public function __construct(
        private readonly string $name,
        private readonly InputType&Type $type,
        private readonly mixed $resolver,
        private readonly SourceInputPropertyResolver|SourceConstructorParameterResolver|SourceMethodResolver|ServiceResolver $originalResolver,
        private readonly array $parameters = [],
        private readonly bool $injectSource = false,
        private readonly bool $forConstructorHydration = false,
        private readonly string|null $description = null,
        private readonly MiddlewareAnnotations $middlewareAnnotations = new MiddlewareAnnotations([]),
        private readonly bool $isUpdate = false,
        private readonly bool $hasDefaultValue = false,
        private readonly mixed $defaultValue = null,
        private readonly bool $undefinedWhenOmitted = false,
        private readonly array $descriptionItems = [],
    )
    {
    }

    /** Whether an omitted field hydrates its constructor parameter or property with Undefined */
    public function isUndefinedWhenOmitted(): bool
    {
        return $this->undefinedWhenOmitted;
    }

    public function withUndefinedWhenOmitted(bool $undefinedWhenOmitted): self
    {
        return $this->with(undefinedWhenOmitted: $undefinedWhenOmitted);
    }

    /** @deprecated Look at the type and the default value. Removed in GraphQLite 9. */
    public function isUpdate(): bool
    {
        return $this->isUpdate;
    }

    /** @deprecated Remove the call, or use withHasDefaultValue(false) instead of withIsUpdate(true). Removed in GraphQLite 9. */
    public function withIsUpdate(bool $isUpdate): self
    {
        Deprecation::removed(
            'InputFieldDescriptor::withIsUpdate()',
            'Remove the call, or use withHasDefaultValue(false) instead of withIsUpdate(true).',
        );

        return $this->with(isUpdate: $isUpdate);
    }

    public function hasDefaultValue(): bool
    {
        return $this->hasDefaultValue;
    }

    public function withHasDefaultValue(bool $hasDefaultValue): self
    {
        return $this->with(hasDefaultValue: $hasDefaultValue);
    }

    public function getDefaultValue(): mixed
    {
        return $this->defaultValue;
    }

    public function withDefaultValue(mixed $defaultValue): self
    {
        return $this->with(defaultValue: $defaultValue);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function withName(string $name): self
    {
        return $this->with(name: $name);
    }

    public function getType(): InputType&Type
    {
        return $this->type;
    }

    public function withType(InputType&Type $type): self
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

    /**
     * @deprecated Check whether {@see getOriginalResolver()} is a {@see SourceConstructorParameterResolver}.
     *     Removed in GraphQLite 9.
     */
    public function isForConstructorHydration(): bool
    {
        return $this->forConstructorHydration;
    }

    /** @deprecated In GraphQLite 9 it follows from the original resolver, and this method is removed. */
    public function withForConstructorHydration(bool $forConstructorHydration): self
    {
        return $this->with(forConstructorHydration: $forConstructorHydration);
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
    public function getOriginalResolver(): SourceInputPropertyResolver|SourceConstructorParameterResolver|SourceMethodResolver|ServiceResolver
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
