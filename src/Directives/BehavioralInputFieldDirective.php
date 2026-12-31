<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use TheCodingMachine\GraphQLite\InputFieldDescriptor;

/**
 * An {@see InputFieldDirective} that also runs behavior. The {@see applyToInputField} hooks run in
 * declaration order, after all input field middlewares.
 *
 * A resolver installed with `withResolver()` is not called for a user that `#[Logged]` or `#[Right]`
 * refuses. It wraps the `#[Security]` checks: code it runs before calling the wrapped resolver runs
 * before them.
 */
interface BehavioralInputFieldDirective extends InputFieldDirective
{
    /** The input field to publish, or null to leave it out of the schema */
    public function applyToInputField(InputFieldDescriptor $field): InputFieldDescriptor|null;
}
