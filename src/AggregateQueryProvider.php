<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;

use function array_keys;
use function array_map;
use function array_merge;
use function array_reverse;
use function array_values;
use function is_array;
use function iterator_to_array;

/**
 * A query provider that aggregates several query providers together; the last one wins when two have a field of one name.
 */
final class AggregateQueryProvider implements LazyQueryProviderInterface
{
    /** @var list<QueryProviderInterface> */
    private readonly array $queryProviders;

    /** @var array<string, array<int, array<string, FieldDefinition>>> By operation, position of the provider and field name */
    private array $completeLists = [];

    /** @param iterable<QueryProviderInterface> $queryProviders */
    public function __construct(iterable $queryProviders)
    {
        $this->queryProviders = is_array($queryProviders)
            ? array_values($queryProviders)
            : iterator_to_array($queryProviders, false);
    }

    /** @return array<string, FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        return array_merge(...array_map(
            fn (int $position): array => $this->getCompleteList($position, $operation),
            array_keys($this->queryProviders),
        ));
    }

    public function findField(Operation $operation, string $name): FieldDefinition|null
    {
        foreach (array_reverse($this->queryProviders, true) as $position => $queryProvider) {
            $field = $queryProvider instanceof LazyQueryProviderInterface
                ? $queryProvider->findField($operation, $name)
                : $this->getCompleteList($position, $operation)[$name] ?? null;
            if ($field !== null) {
                return $field;
            }
        }

        return null;
    }

    /** @return array<string, FieldDefinition> */
    private function getCompleteList(int $position, Operation $operation): array
    {
        if (! isset($this->completeLists[$operation->value][$position])) {
            $fields = [];
            foreach ($this->queryProviders[$position]->getFields($operation) as $field) {
                $fields[$field->getName()] = $field;
            }
            $this->completeLists[$operation->value][$position] = $fields;
        }

        return $this->completeLists[$operation->value][$position];
    }
}
