<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder;

use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

/** One class for output and input fields */
final class TracingMiddleware implements FieldMiddlewareInterface, InputFieldMiddlewareInterface
{
    public function __construct(private readonly string $name)
    {
    }

    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        return $field
            ->withAddedDescriptionItem($this->name)
            ->withResolver(Trace::wrap($this->name, $field->getResolver()));
    }

    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor
    {
        return $field
            ->withAddedDescriptionItem($this->name)
            ->withResolver(Trace::wrap($this->name, $field->getResolver()));
    }
}
