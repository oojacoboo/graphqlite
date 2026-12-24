<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\InputField;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;

/** @deprecated Put the work of a middleware in processInputField(), which gets no handler. Removed in GraphQLite 9. */
interface InputFieldHandlerInterface
{
    /**
     * Handles a input field descriptor and produces a input field.
     *
     * May call other collaborating code to generate the field.
     */
    public function handle(InputFieldDescriptor $inputFieldDescriptor): InputField|null;
}
