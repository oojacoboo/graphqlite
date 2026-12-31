<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Closure;
use GraphQL\Deferred;
use GraphQL\Executor\Promise\Adapter\SyncPromise;
use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\ListOfType;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;
use TheCodingMachine\GraphQLite\Middlewares\AccessResolver;
use TheCodingMachine\GraphQLite\Middlewares\ResolverInterface;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use Throwable;

use function in_array;

/**
 * A GraphQL field that maps to a PHP method automatically.
 *
 * @internal
 */
final class QueryField extends FieldDefinition
{
    /** The name before a middleware could change it */
    public readonly string $declaredName;

    /** The class and the member or #[SourceField] it was read from; null when the class can tell only at run time */
    public string|null $origin = null;

    public function __construct(QueryFieldDescriptor $descriptor, string|null $declaredName = null)
    {
        $name = $descriptor->getName();
        $this->declaredName = $declaredName ?? $name;
        $parameters = $descriptor->getParameters();
        $resolver = $descriptor->getResolver();
        $originalResolver = $descriptor->getOriginalResolver();
        $wrappedAccessResolver = $resolver instanceof AccessResolver ? null : $descriptor->getAccessResolver();

        $config = [
            'name' => $name,
            'type' => $descriptor->getType(),
            'args' => InputTypeUtils::getInputTypeArgs($parameters),
            'complexity' => $descriptor->getComplexity(),
            'astNode' => $descriptor->getAstNode(),
        ];
        $description = DescriptionResolver::appendItems($descriptor->getDescription(), $descriptor->getDescriptionItems());
        // An empty string and '0' count as "not given", for the description and for the deprecation reason
        if (! in_array($description, [null, '', '0'], true)) {
            $config['description'] = $description;
        }
        $deprecationReason = $descriptor->getDeprecationReason();
        if (! in_array($deprecationReason, [null, '', '0'], true)) {
            $config['deprecationReason'] = $deprecationReason;
        }

        $wrapMissingArgument = static fn (MissingArgumentException $e): MissingArgumentException => MissingArgumentException::wrapWithFieldContext($e, $name, $resolver);

        $answerArgumentError = $wrappedAccessResolver === null
            ? null
            : fn (Throwable $e): mixed => $this->resolveWithPromise($wrappedAccessResolver->answerArgumentError($e), $originalResolver);

        $config['resolve'] = function (object|null $source, array $args, mixed $context, ResolveInfo $info) use ($parameters, $originalResolver, $resolver, $wrapMissingArgument, $answerArgumentError): mixed {
            if ($resolver instanceof AccessResolver) {
                $refusal = $resolver->findCallerRefusal();
                if ($refusal !== null) {
                    return $this->resolveWithPromise($resolver->refuse($refusal), $originalResolver);
                }
            }

            try {
                $toPassArgs = ResolveUtils::resolveParameters($parameters, $source, $args, $context, $info, $wrapMissingArgument);
            } catch (Throwable $e) {
                return $answerArgumentError === null ? throw $e : $answerArgumentError($e);
            }

            $callResolver = function (...$args) use ($originalResolver, $source, $resolver) {
                $result = $resolver instanceof AccessResolver
                    ? $resolver->resolveForAdmittedCaller($source, ...$args)
                    : $resolver($source, ...$args);

                return $this->resolveWithPromise($result, $originalResolver);
            };

            // GraphQL allows deferring resolving the field's value using promises, i.e. they call the resolve
            // function ahead of time for all of the fields (allowing us to gather all calls and do something
            // in batch, like prefetch) and then resolve the promises as needed. To support that for prefetch,
            // we're checking if any of the resolved parameters returned a promise. If they did, we know
            // that the value should also be resolved using a promise, so we're wrapping it in one.
            return $this->deferred($toPassArgs, $callResolver, $answerArgumentError);
        };

        parent::__construct($config);
    }

    private function resolveWithPromise(mixed $result, ResolverInterface $originalResolver): mixed
    {
        // Shorthand for deferring field execution. This does two things:
        // - removes the dependency on `GraphQL\Deferred` from user land code
        // - allows inferring the type from PHPDoc (Closure(): Type), unlike Deferred, which is not generic
        if ($result instanceof Closure) {
            $result = new Deferred($result);
        }

        if ($result instanceof SyncPromise) {
            return $result->then(fn ($resolvedValue) => $this->resolveWithPromise($resolvedValue, $originalResolver));
        }

        try {
            $this->assertReturnType($result);
        } catch (TypeMismatchRuntimeException $e) {
            $e->addInfo($this->name, $originalResolver->toString());

            throw $e;
        }

        return $result;
    }

    /**
     * This method checks the returned value of the resolver to be sure it matches the documented return type.
     * We are sure the returned value is of the correct type... except if the return type is type-hinted as an array.
     * In this case, PHP does nothing for us and we should check the user returned what he documented.
     */
    private function assertReturnType(mixed $result): void
    {
        $type = Type::getNullableType($this->getType());
        if (! $type instanceof ListOfType) {
            return;
        }

        ResolveUtils::assertInnerReturnType($result, $type);
    }

    /**
     * Create Deferred if any of arguments contain promise
     *
     * @param array<int, mixed> $toPassArgs
     * @param (Closure(Throwable): mixed)|null $answerArgumentError Given the error of an argument whose promise is rejected
     */
    public static function deferred(array $toPassArgs, Closure $callResolver, Closure|null $answerArgumentError = null): mixed
    {
        $deferredArgument = null;
        foreach ($toPassArgs as $position => $toPassArg) {
            if ($toPassArg instanceof SyncPromise) {
                $deferredArgument = $toPassArg->then(static function ($resolvedValue) use ($toPassArgs, $position, $callResolver, $answerArgumentError) {
                    $toPassArgs[$position] = $resolvedValue;
                    return self::deferred($toPassArgs, $callResolver, $answerArgumentError);
                }, $answerArgumentError);
                break;
            }
        }

        return $deferredArgument ?? $callResolver(...$toPassArgs);
    }
}
