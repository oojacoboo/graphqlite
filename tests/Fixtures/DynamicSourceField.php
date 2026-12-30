<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures;

use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\SourceFieldInterface;

class DynamicSourceField implements SourceFieldInterface
{
    public function __construct(private readonly string $name)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getOutputType(): string|null
    {
        return null;
    }

    public function getPhpType(): string|null
    {
        return null;
    }

    public function getDescription(): string|null
    {
        return null;
    }

    public function getSourceName(): string|null
    {
        return null;
    }

    public function getMiddlewareAnnotations(): MiddlewareAnnotations
    {
        return new MiddlewareAnnotations([]);
    }

    public function getParameterAnnotations(): array
    {
        return [];
    }

    public function shouldFetchFromMagicProperty(): bool
    {
        return false;
    }
}
