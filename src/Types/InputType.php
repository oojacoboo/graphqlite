<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use ArgumentCountError;
use GraphQL\Type\Definition\ResolveInfo;
use ReflectionClass;
use TheCodingMachine\GraphQLite\FailedResolvingInputType;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\InputField;

use function array_key_exists;

/**
 * A class that maps input described by class to the GraphQL input object.
 */
class InputType extends MutableInputObjectType implements ResolvableMutableInputInterface
{
    /** @param class-string $className */
    public function __construct(
        private string $className,
        string $inputName,
        string|null $description,
        FieldsBuilder $fieldsBuilder,
        private InputTypeValidatorInterface|null $inputTypeValidator = null,
    ) {
        $reflection = new ReflectionClass($className);
        if (! $reflection->isInstantiable()) {
            throw FailedResolvingInputType::createForNotInstantiableClass($className);
        }

        parent::__construct([
            'name' => $inputName,
            'description' => $description,
            'fields' => static fn (): array => $fieldsBuilder->getInputFields($className, $inputName),
        ]);
    }

    /** @param array<string, mixed> $args */
    public function resolve(object|null $source, array $args, mixed $context, ResolveInfo $resolveInfo): object
    {
        $this->assertOneOf($args);

        // Sometimes developers may wish to pull the source from somewhere (like a model from a database)
        // instead of actually creating a new instance. So if given, we'll use that.
        $source = $this->createInstance($this->makeConstructorArgs($source, $args, $context, $resolveInfo));

        foreach ($this->getFields() as $inputField) {
            if (! $inputField instanceof InputField || $inputField->forConstructorHydration()) {
                continue;
            }

            $name = $inputField->name;
            if (! array_key_exists($name, $args)) {
                if ($inputField->isUndefinedWhenOmitted()) {
                    $inputField->resolveOmitted($source);
                }

                continue;
            }

            $resolve = $inputField->getResolve();
            $resolve($source, $args, $context, $resolveInfo);
        }

        if ($this->inputTypeValidator && $this->inputTypeValidator->isEnabled()) {
            $this->inputTypeValidator->validate($source);
        }

        return $source;
    }

    public function decorate(callable $decorator): void
    {
        throw FailedResolvingInputType::createForDecorator($this->className);
    }

    /**
     * @param array<string, mixed> $args
     *
     * @return array<string, mixed>
     */
    private function makeConstructorArgs(object|null $source, array $args, mixed $context, ResolveInfo $resolveInfo): array
    {
        $constructorArgs = [];
        foreach ($this->getFields() as $constructorInputField) {
            if (! $constructorInputField instanceof InputField || ! $constructorInputField->forConstructorHydration()) {
                continue;
            }

            $name = $constructorInputField->name;
            $resolve = $constructorInputField->getResolve();

            if (! array_key_exists($name, $args)) {
                if ($constructorInputField->isUndefinedWhenOmitted()) {
                    $constructorArgs[$name] = $constructorInputField->resolveOmitted($source);
                }

                continue;
            }

            // Although $source will most likely be either `null` or unused by the resolver, we'll still
            // pass it in there in case the developer does want to use a source somehow.
            $constructorArgs[$name] = $resolve($source, $args, $context, $resolveInfo);
        }

        return $constructorArgs;
    }

    /**
     * Creates an instance of the input class.
     *
     * @param array<string, mixed> $values
     */
    private function createInstance(array $values): object
    {
        $refClass = new ReflectionClass($this->className);

        try {
            // This is the same as named parameters syntax, meaning default values are automatically used
            // and any missing properties without default values will throw a fatal error.
            return $refClass->newInstance(...$values);
        } catch (ArgumentCountError $e) {
            throw FailedResolvingInputType::createForMissingConstructorParameter($e);
        }
    }
}
