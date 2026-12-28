<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Closure;
use GraphQL\Error\ClientAware;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Exceptions\GraphQLAggregateException;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use Throwable;

use function is_array;
use function is_iterable;
use function is_object;

/**
 * Resolves the arguments of a method and checks the value it returns
 *
 * @internal
 */
final class ResolveUtils
{
    /**
     * The value of each parameter; failures that are safe for the client are thrown together at the end
     *
     * @param array<string, ParameterInterface> $parameters
     * @param array<string, mixed> $args
     * @param Closure(MissingArgumentException): MissingArgumentException $wrapMissingArgument Names the field, factory or decorator
     *
     * @return list<mixed>
     */
    public static function resolveParameters(
        array $parameters,
        object|null $source,
        array $args,
        mixed $context,
        ResolveInfo $info,
        Closure $wrapMissingArgument,
    ): array
    {
        $values = [];
        /** @var list<ClientAware&Throwable> $exceptions */
        $exceptions = [];
        foreach ($parameters as $parameter) {
            /** @psalm-suppress InvalidCatch PHP catches by any interface, and ClientAware does not extend Throwable */
            try {
                $values[] = $parameter->resolve($source, $args, $context, $info);
            } catch (MissingArgumentException $e) {
                throw $wrapMissingArgument($e);
            } catch (ClientAware $e) {
                $exceptions[] = $e;
            }
        }
        GraphQLAggregateException::throwExceptions($exceptions);

        return $values;
    }

    public static function assertInnerReturnType(mixed $result, Type $type): void
    {
        if ($type instanceof NonNull && $result === null) {
            throw TypeMismatchRuntimeException::unexpectedNullValue($type);
        }
        if ($result === null) {
            return;
        }
        $type = Type::getNullableType($type);
        if ($type instanceof ListOfType) {
            if (! is_iterable($result)) {
                throw TypeMismatchRuntimeException::expectedIterable($result);
            }
            // If this is an array, we can scan it and check the types.
            if (is_array($result)) {
                foreach ($result as $item) {
                    self::assertInnerReturnType($item, $type->getWrappedType());
                }
            }
            // TODO: if this is an iterable (not an array, we might want to wrap the iterable in another
            // iterable that checks the type.
        }
        if (! ($type instanceof ObjectType)) {
            return;
        }

        if (! is_object($result)) {
            throw TypeMismatchRuntimeException::expectedObject($result);
        }
        // TODO: it would be great to check if this is the actual object type we were expecting
    }
}
