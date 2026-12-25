<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\InputField;
use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Security\AccessCheck;

/**
 * Throws when the caller may not write to the input field
 *
 * @internal
 */
final class AccessInputFieldMiddleware implements InputFieldMiddlewareInterface
{
    public function __construct(private readonly AccessCheck $accessCheck)
    {
    }

    public function process(InputFieldDescriptor $inputFieldDescriptor, InputFieldHandlerInterface $inputFieldHandler): InputField|null
    {
        $findRefusal = $this->accessCheck->forField($inputFieldDescriptor);
        if ($findRefusal === null) {
            return $inputFieldHandler->handle($inputFieldDescriptor);
        }

        $resolver = $inputFieldDescriptor->getResolver();

        return $inputFieldHandler->handle($inputFieldDescriptor->withResolver(
            function (object|null $source, mixed ...$arguments) use ($findRefusal, $resolver): mixed {
                $refusal = $findRefusal($source, $arguments);

                return $refusal === null
                    ? $resolver($source, ...$arguments)
                    : throw $this->accessCheck->toException($refusal);
            },
        ));
    }
}
