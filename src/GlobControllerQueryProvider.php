<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;

use function array_diff_key;
use function array_filter;

/**
 * Scans all the classes in a given namespace of the main project (not the vendor directory).
 * Analyzes all classes and detects the #[Query], #[Mutation] and #[Subscription] attributes.
 *
 * Assumes that the container contains a class whose identifier is the same as the class name.
 *
 * @phpstan-type ControllerIndex array{controllers: list<class-string>, declaredIn: array<value-of<Operation>, array<string, class-string>>}
 */
final class GlobControllerQueryProvider implements LazyQueryProviderInterface
{
    /**
     * The controllers, and which of them declares each root field
     *
     * The field names are the declared ones, before any field middleware runs. An operation type is left out when two of
     * its fields are declared under one name, so that the complete list is built, which refuses the duplicate.
     *
     * @var ControllerIndex|null
     */
    private array|null $index = null;

    /** Remembers the complete list of each operation type, by the names the field middlewares left */
    private AggregateQueryProvider|null $completeLists = null;

    /** @param ContainerInterface $container The container we will fetch controllers from. */
    public function __construct(
        private readonly FieldsBuilder $fieldsBuilder,
        private readonly ContainerInterface $container,
        private readonly ClassFinder $classFinder,
        private readonly ClassFinderComputedCache $classFinderComputedCache,
    )
    {
    }

    private function getCompleteLists(): AggregateQueryProvider
    {
        return $this->completeLists ??= new AggregateQueryProvider([
            new AggregateControllerQueryProvider($this->getIndex()['controllers'], $this->fieldsBuilder, $this->container),
        ]);
    }

    /** @return ControllerIndex */
    private function getIndex(): array
    {
        /** @phpstan-ignore return.type, assign.propertyType */
        return $this->index ??= $this->classFinderComputedCache->compute(
            $this->classFinder,
            'globQueryProvider.operations',
            function (ReflectionClass $classReflection): array|null {
                if (! $classReflection->isInstantiable() || ! $this->container->has($classReflection->getName())) {
                    return null;
                }

                $fieldNames = [];
                foreach (Operation::cases() as $operation) {
                    $fieldNames[$operation->value] = $this->fieldsBuilder->getOperationNames($classReflection, $operation);
                }

                if (array_filter($fieldNames) === []) {
                    return null;
                }

                return [$classReflection->getName(), $fieldNames];
            },
            static function (array $entries): array {
                $controllers = [];
                $declaredIn = [];
                $duplicated = [];

                foreach (array_filter($entries) as [$controller, $fieldNames]) {
                    $controllers[] = $controller;
                    foreach ($fieldNames as $operation => $names) {
                        foreach ($names as $name) {
                            if (isset($declaredIn[$operation][$name])) {
                                $duplicated[$operation] = true;
                            }
                            $declaredIn[$operation][$name] = $controller;
                        }
                    }
                }

                return ['controllers' => $controllers, 'declaredIn' => array_diff_key($declaredIn, $duplicated)];
            },
        );
    }

    /** @return array<string, FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        return $this->getCompleteLists()->getFields($operation);
    }

    public function findField(Operation $operation, string $name): FieldDefinition|null
    {
        $controller = $this->getIndex()['declaredIn'][$operation->value][$name] ?? null;
        $field = $controller === null
            ? null
            : $this->fieldsBuilder->getOperation($this->container->get($controller), $operation, $name);

        // A field middleware may have hidden or renamed it, or given its name to another field.
        return $field?->getName() === $name ? $field : $this->getCompleteLists()->findField($operation, $name);
    }
}
