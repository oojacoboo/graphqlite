<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\InputObjectType;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionFunctionAbstract;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\Attributes\Factory;
use TheCodingMachine\GraphQLite\Directives\DirectiveApplier;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\DocBlockFactory;
use TheCodingMachine\GraphQLite\Types\InputType;
use TheCodingMachine\GraphQLite\Types\InputTypeValidatorInterface;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputInterface;
use TheCodingMachine\GraphQLite\Types\ResolvableMutableInputObjectType;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;

use function array_shift;
use function assert;
use function is_callable;

/**
 * This class is in charge of creating Webonyx InputTypes from #[Factory] attributes.
 */
class InputTypeGenerator
{
    /** @var array<string, ResolvableMutableInputObjectType> */
    private array $factoryCache = [];
    /** @var array<string, InputType> */
    private array $inputCache = [];

    /** Built by {@see SchemaFactory}. */
    public function __construct(
        private InputTypeUtils $inputTypeUtils,
        private FieldsBuilder $fieldsBuilder,
        private InputTypeValidatorInterface|null $inputTypeValidator,
        private DocBlockFactory $docBlockFactory,
        private DescriptionResolver $descriptionResolver,
        private DirectiveApplier $directiveApplier,
    ) {
    }

    public function mapFactoryMethod(string $factory, string $methodName, ContainerInterface $container): ResolvableMutableInputObjectType
    {
        $method = new ReflectionMethod($factory, $methodName);

        if ($method->isStatic()) {
            $object = $factory;
        } else {
            $object = $container->get($factory);
        }

        [$inputName, $className] = $this->inputTypeUtils->getInputTypeNameAndClassName($method);

        if (! isset($this->factoryCache[$inputName])) {
            $type = new ResolvableMutableInputObjectType(
                $inputName,
                $this->fieldsBuilder,
                $object,
                $methodName,
                $this->resolveFactoryDescription($method),
                $this->canBeInstantiatedWithoutParameter($method, false),
            );

            /** @var class-string $factoryClass */
            $factoryClass = $factory;

            $decorated = $this->directiveApplier->applyToInputObjectType($type, new ReflectionClass($factoryClass));
            assert($decorated instanceof ResolvableMutableInputObjectType);
            $this->factoryCache[$inputName] = $decorated;
        }

        return $this->factoryCache[$inputName];
    }

    /**
     * Resolves the description for an input type produced by a #[Factory]-annotated method,
     * combining an explicit {@see Factory::$description} with an optional docblock fallback
     * according to the configured {@see DescriptionResolver}.
     */
    private function resolveFactoryDescription(ReflectionMethod $method): string|null
    {
        $factory = AttributeReader::first($method, Factory::class);
        $explicit = $factory?->getDescription();

        $docblockDerived = null;
        if ($this->descriptionResolver->isDocblockFallbackEnabled()) {
            $summary = $this->docBlockFactory->create($method)->getSummary();
            $docblockDerived = $summary === '' ? null : $summary;
        }

        return $this->descriptionResolver->resolve($explicit, $docblockDerived);
    }

    /** @param class-string<object> $className */
    public function mapInput(string $className, string $inputName, string|null $description): InputType
    {
        if (! isset($this->inputCache[$inputName])) {
            $type = new InputType(
                $className,
                $inputName,
                $description,
                $this->fieldsBuilder,
                $this->inputTypeValidator,
            );

            $decorated = $this->directiveApplier->applyToInputObjectType($type, new ReflectionClass($className));
            assert($decorated instanceof InputType);
            $this->inputCache[$inputName] = $decorated;
        }

        return $this->inputCache[$inputName];
    }

    public static function canBeInstantiatedWithoutParameter(ReflectionFunctionAbstract $refMethod, bool $skipFirstArgument): bool
    {
        $nbParams = $refMethod->getNumberOfRequiredParameters();
        if (($nbParams === 0 && $skipFirstArgument === false) || ($nbParams <= 1 && $skipFirstArgument === true)) {
            return true;
        }

        $parameters = $refMethod->getParameters();

        if ($skipFirstArgument) {
            array_shift($parameters);
        }

        // Let's scan all the parameters. They must either have a default value or be nullable.
        foreach ($parameters as $parameter) {
            if (! $parameter->isDefaultValueAvailable() && ! $parameter->allowsNull()) {
                return false;
            }
        }

        return true;
    }

    /** @param ResolvableMutableInputInterface&InputObjectType $inputType */
    public function decorateInputType(string $className, string $methodName, ResolvableMutableInputInterface $inputType, ContainerInterface $container): void
    {
        $method = new ReflectionMethod($className, $methodName);

        if ($method->isStatic()) {
            $object = $className;
        } else {
            $object = $container->get($className);
        }

        $callable = [$object, $methodName];
        assert(is_callable($callable));
        $inputType->decorate($callable);
    }
}
