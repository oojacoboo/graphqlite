<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;

/**
 * Provides queries, mutations and subscriptions to put in the GraphQL schema
 */
interface QueryProviderInterface
{
    /** @return array<FieldDefinition> Fields are known by their own name; the keys are ignored. */
    public function getFields(Operation $operation): array;
}
