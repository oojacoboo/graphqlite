<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;

/**
 * A query provider that can build one root field without building the others
 *
 * @unstable See https://graphqlite.thecodingmachine.io/docs/semver.html
 */
interface LazyQueryProviderInterface extends QueryProviderInterface
{
    /** Returns null only when {@see QueryProviderInterface::getFields()} holds no field of this name. */
    public function findField(Operation $operation, string $name): FieldDefinition|null;
}
