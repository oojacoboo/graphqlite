<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

/**
 * A {@see FieldDirective} that also runs behavior. The {@see applyToField} hooks run in declaration
 * order, after all field middlewares.
 *
 * A resolver installed with `withResolver()` is not called for a user that `#[Logged]` or `#[Right]`
 * refuses. It wraps the `#[Security]` checks: code it runs before calling the wrapped resolver runs
 * before them.
 */
interface BehavioralFieldDirective extends FieldDirective
{
    /** The field to publish, or null to leave it out of the schema */
    public function applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor|null;
}
