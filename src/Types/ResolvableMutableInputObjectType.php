<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use Closure;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ResolveInfo;
use ReflectionException;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\InputTypeGenerator;
use TheCodingMachine\GraphQLite\InputTypeUtils;
use TheCodingMachine\GraphQLite\Parameters\MissingArgumentException;
use TheCodingMachine\GraphQLite\Parameters\ParameterInterface;
use TheCodingMachine\GraphQLite\ResolveUtils;

use function assert;
use function count;
use function is_array;
use function is_callable;

/**
 * A GraphQL input object that can be resolved using a factory
 *
 * @phpstan-import-type FieldConfig from InputObjectType
 */
class ResolvableMutableInputObjectType extends MutableInputObjectType implements ResolvableMutableInputInterface
{
    /**
     * @var callable-array&array{object|class-string, string}
     * @psalm-var callable-array{0: object|class-string, 1: string}
     */
    private array $resolve;
    /** @var array<string, ParameterInterface>|null */
    private array|null $parameters = null;
    /**
     * The list of decorator callables to be applied.
     *
     * @var array<int, callable>
     */
    private array $decorators = [];
    /**
     * The list of decorator parameters to be applied.
     * The key matches the key of $this->decorators
     *
     * @var array<int, array<string, ParameterInterface>>
     */
    private array $decoratorsParameters = [];

    /** @param object|class-string $factory */
    public function __construct(
        string $name,
        private FieldsBuilder $fieldsBuilder,
        object|string $factory,
        string $methodName,
        string|null $description,
        private bool $canBeInstantiatedWithoutParameters,
    ) {
        $resolve = [$factory, $methodName];
        assert(is_callable($resolve));
        $this->resolve = $resolve;

        /**
         * @return iterable<FieldConfig>
         *
         * @throws ReflectionException
         */
        $fields = function (): array {
            return InputTypeUtils::getInputTypeArgs($this->getParameters());
        };

        $config = [
            'name' => $name,
            'fields' => $fields,
        ];
        if ($description) {
            $config['description'] = $description;
        }

        parent::__construct($config);
    }

    /**
     * @return array<string, ParameterInterface>
     *
     * @throws ReflectionException
     */
    private function getParameters(): array
    {
        if ($this->parameters === null) {
            $method = new ReflectionMethod($this->resolve[0], $this->resolve[1]);
            $this->parameters = $this->fieldsBuilder->getParameters($method);
        }

        return $this->parameters;
    }

    /** @return array<string, ParameterInterface> */
    private function getParametersForDecorator(int $key): array
    {
        if (! isset($this->decoratorsParameters[$key])) {
            /** @var array{object|class-string, string} $decorator */
            $decorator = $this->decorators[$key];
            $method = new ReflectionMethod($decorator[0], $decorator[1]);
            $this->decoratorsParameters[$key] = $this->fieldsBuilder->getParametersForDecorator($method);
        }

        return $this->decoratorsParameters[$key];
    }

    /** @param array<string, mixed> $args */
    public function resolve(object|null $source, array $args, mixed $context, ResolveInfo $resolveInfo): object
    {
        $this->assertOneOf($args);

        $toPassArgs = ResolveUtils::resolveParameters(
            $this->getParameters(),
            $source,
            $args,
            $context,
            $resolveInfo,
            fn (MissingArgumentException $e) => MissingArgumentException::wrapWithFactoryContext($e, $this->name, $this->resolve),
        );
        $object = ($this->resolve)(...$toPassArgs);

        foreach ($this->decorators as $key => $decorator) {
            $toPassArgs = ResolveUtils::resolveParameters(
                $this->getParametersForDecorator($key),
                $source,
                $args,
                $context,
                $resolveInfo,
                fn (MissingArgumentException $e) => MissingArgumentException::wrapWithDecoratorContext($e, $this->name, $decorator),
            );
            $object = $decorator($object, ...$toPassArgs);
        }

        return $object;
    }

    /** @param callable&array<int, object|string> $decorator */
    public function decorate(callable $decorator): void
    {
        $this->decorators[] = $decorator;

        $key = count($this->decorators) - 1;

        $this->addFields(function () use ($key) {
            return InputTypeUtils::getInputTypeArgs($this->getParametersForDecorator($key));
        });

        if (! $this->canBeInstantiatedWithoutParameters || ! is_array($decorator)) {
            return;
        }

        $decoratorReflectionMethod = new ReflectionMethod($decorator[0], $decorator[1]);
        if (InputTypeGenerator::canBeInstantiatedWithoutParameter($decoratorReflectionMethod, true)) {
            return;
        }

        $this->canBeInstantiatedWithoutParameters = false;
    }

    /**
     * Returns what drops the decorators added after this call as well
     *
     * @internal
     */
    public function savepoint(): Closure
    {
        $dropFields = parent::savepoint();
        $decorators = $this->decorators;
        $canBeInstantiated = $this->canBeInstantiatedWithoutParameters;

        return function () use ($dropFields, $decorators, $canBeInstantiated): void {
            $dropFields();
            $this->decorators = $decorators;
            $this->canBeInstantiatedWithoutParameters = $canBeInstantiated;
        };
    }

    public function isInstantiableWithoutParameters(): bool
    {
        // A OneOf input needs one of its fields
        return $this->canBeInstantiatedWithoutParameters && ! $this->isOneOf;
    }
}
