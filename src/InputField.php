<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Error\ClientAware;
use GraphQL\Type\Definition\InputObjectField;
use GraphQL\Type\Definition\InputType;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Exceptions\GraphQLAggregateException;
use TheCodingMachine\GraphQLite\Middlewares\ResolverInterface;
use TheCodingMachine\GraphQLite\Middlewares\SourceInputPropertyResolver;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use TheCodingMachine\GraphQLite\Parameters\SourceParameter;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use Throwable;

/**
 * A GraphQL input field that maps to a PHP method automatically.
 */
final class InputField extends InputObjectField
{
    /** @var callable */
    private $resolve;

    /**
     * @deprecated Use {@see fromFieldDescriptor()}; in GraphQLite 9 the constructor takes the descriptor.
     *
     * @param (Type&InputType) $type
     * @param array<string, ParameterInterface> $arguments Indexed by argument name.
     * @param mixed|null $defaultValue the default value set for this field
     */
    public function __construct(
        string $name,
        InputType $type,
        array $arguments,
        private readonly ResolverInterface $originalResolver,
        callable $resolver,
        private bool $forConstructorHydration,
        string|null $description,
        bool $hasDefaultValue,
        mixed $defaultValue,
        private readonly bool $undefinedWhenOmitted = false,
    ) {
        $config = [
            'name' => $name,
            'type' => $type,
            'description' => $description,
        ];

        if ($hasDefaultValue) {
            $config['defaultValue'] = $defaultValue;
        }

        $this->resolve = function (object|null $source, array $args, $context, ResolveInfo $info) use ($arguments, $originalResolver, $resolver) {
            if ($this->forConstructorHydration) {
                $toPassArgs = [$arguments[$this->name]->resolve($source, $args, $context, $info)];
            } else {
                $toPassArgs = $this->paramsToArguments($arguments, $source, $args, $context, $info, $resolver);
            }

            $result = $resolver($source, ...$toPassArgs);

            try {
                $this->assertInputType($result);
            } catch (TypeMismatchRuntimeException $e) {
                $e->addInfo($this->name, $originalResolver->toString());
                throw $e;
            }

            return $result;
        };

        parent::__construct($config);
    }

    public function getResolve(): callable
    {
        return $this->resolve;
    }

    private function assertInputType(mixed $input): void
    {
        $type = $this->removeNonNull($this->getType());
        if (! $type instanceof ListOfType) {
            return;
        }

        ResolveUtils::assertInnerInputType($input, $type);
    }

    private function removeNonNull(Type $type): Type
    {
        if ($type instanceof NonNull) {
            return $type->getWrappedType();
        }

        return $type;
    }

    public function forConstructorHydration(): bool
    {
        return $this->forConstructorHydration;
    }

    /** Whether an omitted field hydrates its constructor parameter or property with Undefined */
    public function isUndefinedWhenOmitted(): bool
    {
        return $this->undefinedWhenOmitted;
    }

    /**
     * Hydrates an omitted field with Undefined, returning the field's value
     *
     * Skips the middleware: nothing was sent, so there is nothing to authorize. A property the constructor
     * already assigned keeps that value, as it would without Undefined (and a readonly one can't be reassigned).
     */
    public function resolveOmitted(object|null $source): mixed
    {
        $resolver = $this->originalResolver;
        if ($source !== null && $resolver instanceof SourceInputPropertyResolver) {
            $property = $resolver->propertyReflection();
            if (self::isAssigned($property, $source)) {
                return $property->getValue($source);
            }
        }

        return $resolver($source, Undefined::VALUE);
    }

    /** Whether the property holds a value, given an untyped property starts out null rather than uninitialized */
    private static function isAssigned(ReflectionProperty $property, object $source): bool
    {
        if ($property->hasType()) {
            return $property->isInitialized($source);
        }

        return $property->getValue($source) !== null;
    }

    /** In GraphQLite 9 `new InputField($descriptor)` replaces this. */
    public static function fromFieldDescriptor(InputFieldDescriptor $fieldDescriptor): self
    {
        $arguments = $fieldDescriptor->getParameters();
        if ($fieldDescriptor->isInjectSource() === true) {
            $arguments = ['__graphqlite_source' => new SourceParameter()] + $arguments;
        }

        $field = new self(
            $fieldDescriptor->getName(),
            $fieldDescriptor->getType(),
            $arguments,
            $fieldDescriptor->getOriginalResolver(),
            $fieldDescriptor->getResolver(),
            $fieldDescriptor->isForConstructorHydration(),
            DescriptionResolver::appendItems($fieldDescriptor->getDescription(), $fieldDescriptor->getDescriptionItems()),
            $fieldDescriptor->hasDefaultValue(),
            $fieldDescriptor->getDefaultValue(),
            $fieldDescriptor->isUndefinedWhenOmitted(),
        );
        $field->astNode = $fieldDescriptor->getAstNode();
        // The input type builds its fields again from their config
        $field->config['astNode'] = $field->astNode;

        return $field;
    }

    /**
     * Casts parameters array into an array of arguments ready to be passed to the resolver.
     *
     * @param ParameterInterface[] $parameters
     * @param array<string, mixed> $args
     *
     * @return array<int, mixed>
     */
    private function paramsToArguments(array $parameters, object|null $source, array $args, mixed $context, ResolveInfo $info, callable $resolve): array
    {
        $toPassArgs = [];
        /** @var (ClientAware&Throwable)[] $exceptions */
        $exceptions = [];
        foreach ($parameters as $parameter) {
            try {
                $toPassArgs[] = $parameter->resolve($source, $args, $context, $info);
            } catch (MissingArgumentException $e) {
                throw MissingArgumentException::wrapWithFieldContext($e, $this->name, $resolve);
            } catch (ClientAware $e) {
                $exceptions[] = $e;
            }
        }
        GraphQLAggregateException::throwExceptions($exceptions);

        return $toPassArgs;
    }
}
