<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;

/**
 * The method GraphQLite 9 calls on a query provider, answered by the three getters
 *
 * @internal
 */
trait QueryProviderFields
{
    /** @return array<FieldDefinition> */
    public function getFields(Operation $operation): array
    {
        return match ($operation) {
            Operation::Query => $this->getQueries(),
            Operation::Mutation => $this->getMutations(),
            Operation::Subscription => $this->getSubscriptions(),
        };
    }
}
