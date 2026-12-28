<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\RecommendedForms\Models;

/** Its GraphQL type is AuthorType. */
class Author
{
    /** @var array<string, string> */
    private array $attributes = ['penName' => 'George Sand'];

    public function __construct(private readonly string $name)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function __get(string $name): string
    {
        return $this->attributes[$name];
    }
}
