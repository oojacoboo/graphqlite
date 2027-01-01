<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\InputFieldDescriptor;

/** Changes the input fields while they are built, usually for an attribute on them */
interface InputFieldMiddlewareInterface
{
    /** The input field to publish, or null to leave it out of the schema, along with the field it replaces on its input */
    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null;
}
