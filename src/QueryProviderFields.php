<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;

/**
 * The three getters of a query provider, answered by the method GraphQLite 9 calls
 *
 * @internal
 */
trait QueryProviderFields
{
    /** @return array<FieldDefinition> */
    abstract public function getFields(Operation $operation): array;

    /** @return array<FieldDefinition> */
    public function getQueries(): array
    {
        return $this->getFields(Operation::Query);
    }

    /** @return array<FieldDefinition> */
    public function getMutations(): array
    {
        return $this->getFields(Operation::Mutation);
    }

    /** @return array<FieldDefinition> */
    public function getSubscriptions(): array
    {
        return $this->getFields(Operation::Subscription);
    }
}
