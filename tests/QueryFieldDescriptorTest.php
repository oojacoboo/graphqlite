<?php

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\QueryField;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

class QueryFieldDescriptorTest extends TestCase
{
    public function testDescriptionItemsAreKeptApartFromTheDescription(): void
    {
        $resolver = fn () => null;

        $descriptor = (new QueryFieldDescriptor(
            'test',
            Type::string(),
            resolver: $resolver,
            originalResolver: new ServiceResolver($resolver),
            description: 'From the docblock',
        ))
            ->withAddedDescriptionItem('Audience: librarians')
            ->withAddedDescriptionItem('Cost: complexity = 5')
            ->withDescription('Explicit');

        self::assertSame('Explicit', $descriptor->getDescription());
        self::assertSame(['Audience: librarians', 'Cost: complexity = 5'], $descriptor->getDescriptionItems());
        self::assertSame(
            "Explicit\n\n- Audience: librarians\n- Cost: complexity = 5",
            QueryField::fromFieldDescriptor($descriptor)->description,
        );
    }
}
