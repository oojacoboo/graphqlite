<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Directives;

use TheCodingMachine\GraphQLite\InputFieldDescriptor;

/**
 * An {@see InputFieldDirective} that also runs behavior. The {@see applyToInputField} hooks run in
 * declaration order, after all input field middlewares.
 *
 * Being last at build time makes a resolver installed with `withResolver()` the outermost one at
 * request time: code it runs before calling the wrapped resolver runs before the `#[Logged]`,
 * `#[Right]` and `#[Security]` checks.
 */
interface BehavioralInputFieldDirective extends InputFieldDirective
{
    /** The input field to publish, or null to leave it out of the schema */
    public function applyToInputField(InputFieldDescriptor $field): InputFieldDescriptor|null;
}
