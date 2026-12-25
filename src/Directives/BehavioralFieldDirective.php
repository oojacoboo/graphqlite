<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

/**
 * A {@see FieldDirective} that also runs behavior. The {@see applyToField} hooks run in declaration
 * order, after all field middlewares.
 *
 * Being last at build time makes a resolver installed with `withResolver()` the outermost one at
 * request time: code it runs before calling the wrapped resolver runs before the `#[Logged]`,
 * `#[Right]` and `#[Security]` checks.
 */
interface BehavioralFieldDirective extends FieldDirective
{
    /** The field to publish, or null to leave it out of the schema */
    public function applyToField(QueryFieldDescriptor $field): QueryFieldDescriptor|null;
}
