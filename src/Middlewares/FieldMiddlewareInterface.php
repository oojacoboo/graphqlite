<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

/**
 * Changes the fields, queries, mutations and subscriptions while they are built, usually for an attribute on them
 *
 * @unstable See https://graphqlite.thecodingmachine.io/docs/semver.html
 */
interface FieldMiddlewareInterface
{
    /** The field to publish, or null to leave it out of the schema, along with the field it replaces on its type */
    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null;
}
