<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\InputField;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;

/**
 * A middleware use to process annotations when evaluating a input field
 */
interface InputFieldMiddlewareInterface
{
    /**
     * @deprecated Add `processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null` and let this method
     *     call it. Removed in GraphQLite 9.
     */
    public function process(InputFieldDescriptor $inputFieldDescriptor, InputFieldHandlerInterface $inputFieldHandler): InputField|null;
}
