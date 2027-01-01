<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;
use TheCodingMachine\GraphQLite\Utils\UncalledMethods;

use function array_keys;
use function array_map;
use function array_merge;
use function array_push;
use function array_reverse;

/**
 * A query provider that aggregates several query providers together; the last one wins when two have a field of one name.
 */
final class AggregateQueryProvider implements LazyQueryProviderInterface
{
    /** @var list<QueryProviderInterface> */
    private readonly array $queryProviders;

    /** @var array<string, array<int, array<string, FieldDefinition>>> What findField() read, by operation, position of the provider and field name */
    private array $completeLists = [];

    /** @param iterable<QueryProviderInterface> $queryProviders */
    public function __construct(iterable $queryProviders)
    {
        $flattened = [];
        foreach ($queryProviders as $queryProvider) {
            UncalledMethods::refuseInQueryProvider($queryProvider);
            // A nested aggregate may serve several schemas, so the lists it remembers are not used
            array_push($flattened, ...($queryProvider instanceof self ? $queryProvider->queryProviders : [$queryProvider]));
        }
        $this->queryProviders = $flattened;
    }

    /** @return array<string, FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        $lists = array_map(
            fn (int $position): array => $this->getCompleteList($position, $operation),
            array_keys($this->queryProviders),
        );
        // A provider that wraps this one may serve several schemas, and each has to read the fields again
        unset($this->completeLists[$operation->value]);

        return array_merge(...$lists);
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
