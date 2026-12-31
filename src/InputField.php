<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\InputObjectField;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use ReflectionProperty;
use TheCodingMachine\GraphQLite\Middlewares\AccessResolver;
use TheCodingMachine\GraphQLite\Middlewares\ResolverInterface;
use TheCodingMachine\GraphQLite\Middlewares\SourceConstructorParameterResolver;
use TheCodingMachine\GraphQLite\Middlewares\SourceInputPropertyResolver;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use Throwable;

/**
 * A GraphQL input field that maps to a PHP method automatically.
 */
final class InputField extends InputObjectField
{
    /** @var callable */
    private $resolve;

    private readonly ResolverInterface $originalResolver;

    private readonly bool $undefinedWhenOmitted;

    public function __construct(InputFieldDescriptor $descriptor)
    {
        $name = $descriptor->getName();
        $parameters = $descriptor->getParameters();
        $resolver = $descriptor->getResolver();
        $originalResolver = $descriptor->getOriginalResolver();
        $wrappedAccessResolver = $resolver instanceof AccessResolver ? null : $descriptor->getAccessResolver();
        $this->originalResolver = $originalResolver;
        $this->undefinedWhenOmitted = $descriptor->isUndefinedWhenOmitted();

        $config = [
            'name' => $name,
            'type' => $descriptor->getType(),
            'description' => DescriptionResolver::appendItems($descriptor->getDescription(), $descriptor->getDescriptionItems()),
            'astNode' => $descriptor->getAstNode(),
        ];
        if ($descriptor->hasDefaultValue()) {
            $config['defaultValue'] = $descriptor->getDefaultValue();
        }

        $wrapMissingArgument = static fn (MissingArgumentException $e): MissingArgumentException => MissingArgumentException::wrapWithFieldContext($e, $name, $resolver);

        $this->resolve = function (object|null $source, array $args, mixed $context, ResolveInfo $info) use ($parameters, $originalResolver, $resolver, $wrapMissingArgument, $wrappedAccessResolver): mixed {
            if ($resolver instanceof AccessResolver) {
                $refusal = $resolver->findCallerRefusal();
                if ($refusal !== null) {
                    return $resolver->refuse($refusal);
                }
            }

            try {
                $toPassArgs = ResolveUtils::resolveParameters($parameters, $source, $args, $context, $info, $wrapMissingArgument);
            } catch (Throwable $e) {
                return $wrappedAccessResolver === null ? throw $e : $wrappedAccessResolver->answerArgumentError($e);
            }

            $result = $resolver instanceof AccessResolver
                ? $resolver->resolveForAdmittedCaller($source, ...$toPassArgs)
                : $resolver($source, ...$toPassArgs);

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
        $type = Type::getNullableType($this->getType());
        if (! $type instanceof ListOfType) {
            return;
        }

        ResolveUtils::assertInnerReturnType($input, $type);
    }

    /** Whether the field gives a constructor parameter its value */
    public function forConstructorHydration(): bool
    {
        return $this->originalResolver instanceof SourceConstructorParameterResolver;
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
}
