<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag;

use GraphQL\Type\Definition\FieldDefinition;
use TheCodingMachine\GraphQLite\Middlewares\FieldHandlerInterface;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

class SuffixMiddleware implements FieldMiddlewareInterface
{
    public function process(QueryFieldDescriptor $queryFieldDescriptor, FieldHandlerInterface $fieldHandler): FieldDefinition|null
    {
        return $fieldHandler->handle($this->processField($queryFieldDescriptor));
    }

    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        $suffix = $field->getAttributes()->get(Suffix::class);
        if ($suffix === null) {
            return $field;
        }

        $resolver = $field->getResolver();

        return $field->withResolver(static fn (mixed ...$arguments): string => $resolver(...$arguments) . $suffix->suffix);
    }
}
