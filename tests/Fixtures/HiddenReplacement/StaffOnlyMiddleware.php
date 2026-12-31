<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

final class StaffOnlyMiddleware implements FieldMiddlewareInterface, InputFieldMiddlewareInterface
{
    public function __construct(private readonly bool $isStaff)
    {
    }

    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
    {
        return $this->isStaff || $field->getAttributes()->get(StaffOnly::class) === null ? $field : null;
    }

    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor|null
    {
        return $this->isStaff || $field->getAttributes()->get(StaffOnly::class) === null ? $field : null;
    }
}
