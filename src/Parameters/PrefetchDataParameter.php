<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Parameters;

use Closure;
use GraphQL\Deferred;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Type\Definition\ResolveInfo;
use TheCodingMachine\GraphQLite\Context\ContextInterface;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;
use TheCodingMachine\GraphQLite\InputTypeUtils;
use TheCodingMachine\GraphQLite\PrefetchBuffer;
use TheCodingMachine\GraphQLite\ResolveUtils;
use TheCodingMachine\GraphQLite\Utils\Deprecation;
use WeakMap;

use function assert;
use function is_object;

/**
 * Typically the first parameter of "self" fields or the second parameter of "external" fields that will be filled with the data fetched from the prefetch method.
 */
class PrefetchDataParameter implements ParameterInterface, ExpandsInputTypeParameters
{
    /** @var WeakMap<object, PrefetchBuffer>|null By GraphQL context, so an operation's data goes away with its context */
    private WeakMap|null $buffers = null;

    /** @var WeakMap<object, OperationDefinitionNode>|null The last operation seen with a GraphQL context */
    private WeakMap|null $operations = null;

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
        $this->wrapMissingArgument = static fn (MissingArgumentException $e) => MissingArgumentException::wrapWithFieldContext($e, $fieldName, $resolver);
    }

    /** @param array<string, mixed> $args */
    public function resolve(object|null $source, array $args, mixed $context, ResolveInfo $info): Deferred
    {
        assert($source !== null);

        $prefetchBuffer = $this->bufferFor($context);
        $this->noticeSharedContext($context, $info);
        $prefetchBuffer->register($source, $args, $info);

        // The way this works is simple: GraphQL first iterates over every requested field and calls ->resolve()
        // on it. That, in turn, calls this method. GraphQL doesn't need the actual value just yet; it simply
        // calls ->resolve to let developers do complex value fetching.
        //
        // So we record all of these ->resolve() calls, collect them together and when a value is actually
        // needed, GraphQL calls the callback of Deferred below. That's when we call the prefetch method,
        // already knowing all the requested fields (source-arguments combinations).
        return new Deferred(function () use ($source, $info, $context, $args, $prefetchBuffer) {
            if (! $prefetchBuffer->hasResult($source, $args, $info)) {
                $this->processPrefetch($args, $context, $info, $prefetchBuffer);
            }

            return $prefetchBuffer->getResult($source, $args, $info);
        });
    }

    /** The buffer of the operation being executed; the context is the only object that belongs to it */
    private function bufferFor(mixed $context): PrefetchBuffer
    {
        if ($context instanceof ContextInterface) {
            return $context->getPrefetchBuffer($this);
        }

        if (! is_object($context)) {
            throw new GraphQLRuntimeException(
                'A field that uses #[Prefetch] needs a GraphQL context: pass any object, new for each operation, for '
                . 'instance new \TheCodingMachine\GraphQLite\Context\Context().',
            );
        }

        $buffers = $this->buffers ??= new WeakMap();

        return $buffers[$context] ??= new PrefetchBuffer();
    }

    private function noticeSharedContext(object $context, ResolveInfo $info): void
    {
        $operation = $info->operation ?? null;
        $operations = $this->operations ??= new WeakMap();
        $lastOperation = $operations[$context] ?? null;
        if ($operation === null || $operation === $lastOperation) {
            return;
        }

        $operations[$context] = $operation;
        if ($lastOperation === null) {
            return;
        }

        Deprecation::once(
            'One GraphQL context object is used for several operations. GraphQLite 9 no longer resets it, and #[Prefetch] '
            . 'would mix their data. Give each operation its own: $config->setContext(static fn () => new Context()).',
        );
    }

    /** @param array<string, mixed> $args */
    private function processPrefetch(array $args, mixed $context, ResolveInfo $info, PrefetchBuffer $prefetchBuffer): void
    {
        $sources = $prefetchBuffer->getObjectsByArguments($args, $info);
        $prefetchBuffer->purge($args, $info);
        $toPassPrefetchArgs = ResolveUtils::resolveParameters($this->parameters, null, $args, $context, $info, $this->wrapMissingArgument);

        $resolvedValues = ($this->resolver)($sources, ...$toPassPrefetchArgs);

        foreach ($sources as $source) {
            // map results to each source to support old prefetch behavior
            $prefetchBuffer->storeResult($source, $resolvedValues, $args, $info);
        }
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
