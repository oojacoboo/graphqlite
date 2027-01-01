<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Parameters;

use Closure;
use GraphQL\Deferred;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Type\Definition\ResolveInfo;
use TheCodingMachine\GraphQLite\InputTypeUtils;
use TheCodingMachine\GraphQLite\PrefetchBuffer;
use TheCodingMachine\GraphQLite\ResolveUtils;
use WeakMap;

use function assert;
use function is_object;

/**
 * Typically the first parameter of "self" fields or the second parameter of "external" fields that will be filled with the data fetched from the prefetch method.
 */
class PrefetchDataParameter implements ParameterInterface, ExpandsInputTypeParameters
{
    /**
     * @var WeakMap<object, WeakMap<OperationDefinitionNode, PrefetchBuffer>> By GraphQL context, or by parsed operation
     * when the context is not an object, then by parsed operation, so an operation's data goes away with either
     */
    private WeakMap $buffers;

    /** @var Closure(MissingArgumentException): MissingArgumentException */
    private readonly Closure $wrapMissingArgument;

    /**
     * @param callable $resolver
     * @param array<string, ParameterInterface> $parameters Indexed by argument name.
     */
    public function __construct(
        string $fieldName,
        private readonly mixed $resolver,
        public readonly array $parameters,
    )
    {
        $this->buffers = new WeakMap();
        $this->wrapMissingArgument = static fn (MissingArgumentException $e): MissingArgumentException => MissingArgumentException::wrapWithFieldContext($e, $fieldName, $resolver);
    }

    /** @param array<string, mixed> $args */
    public function resolve(object|null $source, array $args, mixed $context, ResolveInfo $info): Deferred
    {
        assert($source !== null);

        $batch = $this->bufferFor($context, $info)->register($source, $args);

        // The way this works is simple: GraphQL first iterates over every requested field and calls ->resolve()
        // on it. That, in turn, calls this method. GraphQL doesn't need the actual value just yet; it simply
        // calls ->resolve to let developers do complex value fetching.
        //
        // So we record all of these ->resolve() calls, collect them together and when a value is actually
        // needed, GraphQL calls the callback of Deferred below. That's when we call the prefetch method,
        // already knowing all the requested fields (source-arguments combinations).
        return new Deferred(fn (): mixed => $batch->resolve(
            fn (array $sources): mixed => ($this->resolver)(
                $sources,
                ...ResolveUtils::resolveParameters($this->parameters, null, $args, $context, $info, $this->wrapMissingArgument),
            ),
        ));
    }

    /**
     * The buffer of the operation being executed
     *
     * Two executions share a buffer only when they execute one parsed document with one context object, or without any.
     */
    private function bufferFor(mixed $context, ResolveInfo $info): PrefetchBuffer
    {
        $owner = is_object($context) ? $context : $info->operation;

        $buffers = $this->buffers[$owner] ?? null;
        if ($buffers === null) {
            /** @var WeakMap<OperationDefinitionNode, PrefetchBuffer> $buffers */
            $buffers = new WeakMap();
            $this->buffers[$owner] = $buffers;
        }

        $buffer = $buffers[$info->operation] ?? null;
        if ($buffer === null) {
            $buffer = new PrefetchBuffer();
            $buffers[$info->operation] = $buffer;
        }

        return $buffer;
    }

    /** @inheritDoc */
    public function toInputTypeParameters(): array
    {
        // Given these signatures:
        //   function name(#[Prefetch('prefetch1') $data1, string $arg2, #[Prefetch('prefetch2') $data2)
        //   function prefetch1(iterable $sources, int $arg1)
        //   function prefetch2(iterable $sources, int $arg3)
        // Then field `name` in GraphQL scheme should look like so: name(arg1: Int!, arg2: String!, arg3: Int!)
        // That's exactly what we're doing here - adding `arg1` and `arg3` from prefetch methods as input params
        return InputTypeUtils::toInputParameters($this->parameters);
    }
}
