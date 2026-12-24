<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Closure;
use GraphQL\Type\Definition\FieldDefinition;
use ReflectionClass;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_filter;
use function array_map;
use function array_merge;
use function array_reverse;
use function count;
use function get_debug_type;
use function is_array;
use function iterator_to_array;
use function sprintf;

/**
 * A query provider that aggregates several query providers together.
 *
 * @final
 */
class AggregateQueryProvider implements LazyQueryProviderInterface
{
    use QueryProviderFields;

    /** @var QueryProviderInterface[] */
    private array $queryProviders;

    /**
     * The complete lists of the providers that cannot be asked for one field, by operation type and provider
     *
     * @var array<string, array<int|string, array<mixed>>>
     */
    private array $completeLists = [];

    /** @param QueryProviderInterface[] $queryProviders */
    public function __construct(iterable $queryProviders)
    {
        // @phpstan-ignore notIdentical.alwaysFalse (the class is only documented as final until GraphQLite 9)
        if (static::class !== self::class) {
            Deprecation::once(sprintf(
                '%s extends AggregateQueryProvider, which is final in GraphQLite 9. Implement QueryProviderInterface and wrap one.',
                get_debug_type($this),
            ));
        }

        $this->queryProviders = is_array($queryProviders)
            ? $queryProviders
            : iterator_to_array($queryProviders);

        foreach ($this->queryProviders as $queryProvider) {
            if (! self::hasFieldsBehindGettersOnly($queryProvider)) {
                continue;
            }

            Deprecation::once(sprintf(
                '%s only provides fields through getQueries(), getMutations() and getSubscriptions(), which GraphQLite 9 no '
                . 'longer calls. Add getFields(Operation $operation) and let the three methods call it.',
                get_debug_type($queryProvider),
            ));
        }
    }

    /** Whether getFields() is missing, or declared above a getter that overrides what it answers */
    private static function hasFieldsBehindGettersOnly(QueryProviderInterface $queryProvider): bool
    {
        $refClass = new ReflectionClass($queryProvider);
        if (! $refClass->hasMethod('getFields')) {
            return true;
        }

        $fieldsClass = $refClass->getMethod('getFields')->getDeclaringClass();
        foreach (['getQueries', 'getMutations', 'getSubscriptions'] as $getter) {
            if ($refClass->getMethod($getter)->getDeclaringClass()->isSubclassOf($fieldsClass)) {
                return true;
            }
        }

        return false;
    }

    /** @return QueryField[] */
    public function getQueries(): array
    {
        $queriesArray = array_map(static function (QueryProviderInterface $queryProvider) {
            return $queryProvider->getQueries();
        }, $this->queryProviders);
        if ($queriesArray === []) {
            return [];
        }

        $queries = array_merge(...$queriesArray);
        $this->noticeOtherFieldsInVersion9($queriesArray, $queries);

        return $queries;
    }

    /** @return QueryField[] */
    public function getMutations(): array
    {
        $mutationsArray = array_map(static function (QueryProviderInterface $queryProvider) {
            return $queryProvider->getMutations();
        }, $this->queryProviders);
        if ($mutationsArray === []) {
            return [];
        }

        $mutations = array_merge(...$mutationsArray);
        $this->noticeOtherFieldsInVersion9($mutationsArray, $mutations);

        return $mutations;
    }

    /** @return QueryField[] */
    public function getSubscriptions(): array
    {
        $subscriptionsArray = array_map(static function (QueryProviderInterface $queryProvider) {
            return $queryProvider->getSubscriptions();
        }, $this->queryProviders);
        if ($subscriptionsArray === []) {
            return [];
        }

        $subscriptions = array_merge(...$subscriptionsArray);
        $this->noticeOtherFieldsInVersion9($subscriptionsArray, $subscriptions);

        return $subscriptions;
    }

    /**
     * @param array<array<FieldDefinition>> $lists By the key of their provider
     * @param array<FieldDefinition> $merged
     */
    private function noticeOtherFieldsInVersion9(array $lists, array $merged): void
    {
        if ($this->noticeOtherThanFields($lists) || count($lists) < 2) {
            return;
        }

        $usedByVersion9 = [];
        foreach ($lists as $fields) {
            $usedByVersion9 = array_merge($usedByVersion9, self::indexByName($fields));
        }

        foreach (self::indexByName($merged) as $name => $field) {
            if ($field === $usedByVersion9[$name]) {
                continue;
            }

            Deprecation::once(sprintf(
                'Field "%s" comes from more than one query provider. GraphQLite 9 always uses the last one and ignores array keys, '
                . 'which gives another field than now. Index the lists by field name, or remove the duplicate.',
                $name,
            ));
        }
    }

    /** @param array<array<mixed>> $lists By the key of their provider */
    private function noticeOtherThanFields(array $lists): bool
    {
        $found = false;
        foreach ($lists as $key => $fields) {
            foreach ($fields as $field) {
                if ($field instanceof FieldDefinition) {
                    continue;
                }

                $found = true;
                // A nested aggregate has named the provider itself.
                if ($this->queryProviders[$key]::class !== self::class) {
                    Deprecation::once(sprintf(
                        '%s returns a field that is not a FieldDefinition object. GraphQLite 9 refuses it. Wrap it: '
                        . 'new FieldDefinition([...]).',
                        get_debug_type($this->queryProviders[$key]),
                    ));
                }

                break;
            }
        }

        return $found;
    }

    /**
     * The field each name leads to when webonyx reads the list
     *
     * @param array<FieldDefinition> $fields
     *
     * @return array<string, FieldDefinition>
     */
    private static function indexByName(array $fields): array
    {
        $fieldsByName = [];
        foreach ($fields as $field) {
            if (! isset($field->name)) {
                continue;
            }

            $fieldsByName[$field->name] = $field;
        }

        return $fieldsByName;
    }

    public function findQuery(string $name): FieldDefinition|null
    {
        return $this->findField(
            'queries',
            $name,
            static fn (LazyQueryProviderInterface $queryProvider) => $queryProvider->findQuery($name),
            static fn (QueryProviderInterface $queryProvider) => $queryProvider->getQueries(),
        );
    }

    public function findMutation(string $name): FieldDefinition|null
    {
        return $this->findField(
            'mutations',
            $name,
            static fn (LazyQueryProviderInterface $queryProvider) => $queryProvider->findMutation($name),
            static fn (QueryProviderInterface $queryProvider) => $queryProvider->getMutations(),
        );
    }

    public function findSubscription(string $name): FieldDefinition|null
    {
        return $this->findField(
            'subscriptions',
            $name,
            static fn (LazyQueryProviderInterface $queryProvider) => $queryProvider->findSubscription($name),
            static fn (QueryProviderInterface $queryProvider) => $queryProvider->getSubscriptions(),
        );
    }

    /**
     * Returns the field that wins in the merged list, or null when only the merged list can tell.
     *
     * @param Closure(LazyQueryProviderInterface): (FieldDefinition|null) $find
     * @param Closure(QueryProviderInterface): array<mixed> $getAll
     */
    private function findField(string $operations, string $name, Closure $find, Closure $getAll): FieldDefinition|null
    {
        // A subclass may add or remove fields in getQueries() and its siblings.
        if (static::class !== self::class) {
            return null;
        }

        $this->completeLists[$operations] ??= array_map($getAll, array_filter(
            $this->queryProviders,
            fn (QueryProviderInterface $queryProvider) => ! $this->isLazy($queryProvider),
        ));

        // The lists are merged by key, then webonyx indexes the result by field name. Which field wins is only certain
        // here when both are the same.
        foreach ($this->completeLists[$operations] as $fields) {
            foreach ($fields as $key => $field) {
                $fieldName = match (true) {
                    $field instanceof FieldDefinition => $field->getName(),
                    is_array($field) => $field['name'] ?? $key,
                    default => $key,
                };
                if ($key !== $name && $fieldName !== $name) {
                    continue;
                }
                if ($key !== $fieldName || ! $field instanceof FieldDefinition) {
                    return null;
                }
            }
        }

        // The last provider wins in the merged list.
        foreach (array_reverse($this->queryProviders, true) as $index => $queryProvider) {
            if ($this->isLazy($queryProvider)) {
                // Its null can mean that it cannot tell, so no provider before it may answer.
                return $find($queryProvider);
            }

            $field = $this->completeLists[$operations][$index][$name] ?? null;
            if ($field instanceof FieldDefinition) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Whether a provider can be asked for one field
     *
     * An aggregate inside this one is not: its null would have the complete list built for each field of the providers
     * before it.
     *
     * @phpstan-assert-if-true LazyQueryProviderInterface $queryProvider
     */
    private function isLazy(QueryProviderInterface $queryProvider): bool
    {
        return $queryProvider instanceof LazyQueryProviderInterface && ! $queryProvider instanceof self;
    }
}
