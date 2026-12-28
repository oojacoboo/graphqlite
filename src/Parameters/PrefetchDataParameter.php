<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Parameters;

use Closure;
use GraphQL\Deferred;
use GraphQL\Type\Definition\ResolveInfo;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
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
    /** @var WeakMap<object, PrefetchBuffer> By GraphQL context, so an operation's data goes away with its context */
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

        $batch = $this->bufferFor($context)->register($source, $args);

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

    /** The buffer of the operation being executed; the context is the only object that belongs to it */
    private function bufferFor(mixed $context): PrefetchBuffer
    {
        if (! is_object($context)) {
            throw new GraphQLRuntimeException(
                'A field that uses #[Prefetch] needs a GraphQL context: pass any object, new for each operation, for '
                . 'instance new \TheCodingMachine\GraphQLite\Context\Context().',
            );
        }

        $buffer = $this->buffers[$context] ?? null;
        if ($buffer === null) {
            $buffer = new PrefetchBuffer();
            $this->buffers[$context] = $buffer;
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
