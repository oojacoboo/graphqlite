<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

final class PublishedAsMiddleware implements FieldMiddlewareInterface, InputFieldMiddlewareInterface
{
    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        return $field->withName($field->getAttributes()->get(PublishedAs::class)->name ?? $field->getName());
    }

    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor
    {
        return $field->withName($field->getAttributes()->get(PublishedAs::class)->name ?? $field->getName());
    }
}
