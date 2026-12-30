<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;

/**
 * Returns a list of queries to be put in the GraphQL schema
 *
 * GraphQLite 9 replaces the three getters with one method. Add it now, put the code there and let the getters call it:
 * `public function getFields(Operation $operation): array`.
 */
interface QueryProviderInterface
{
    /**
     * @deprecated Add getFields(Operation $operation) and let this method call it. Removed in GraphQLite 9.
     *
     * @return FieldDefinition[]
     */
    public function getQueries(): array;

    /**
     * @deprecated Add getFields(Operation $operation) and let this method call it. Removed in GraphQLite 9.
     *
     * @return FieldDefinition[]
     */
    public function getMutations(): array;

    /**
     * @deprecated Add getFields(Operation $operation) and let this method call it. Removed in GraphQLite 9.
     *
     * @return FieldDefinition[]
     */
    public function getSubscriptions(): array;
}
