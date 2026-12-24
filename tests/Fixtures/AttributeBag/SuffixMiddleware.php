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
        $suffix = $queryFieldDescriptor->getAttributes()->get(Suffix::class);
        if ($suffix !== null) {
            $resolver = $queryFieldDescriptor->getResolver();
            $queryFieldDescriptor = $queryFieldDescriptor->withResolver(
                static fn (mixed ...$arguments): string => $resolver(...$arguments) . $suffix->suffix,
            );
        }

        return $fieldHandler->handle($queryFieldDescriptor);
    }
}
