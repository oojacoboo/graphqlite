<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Psr\Container\ContainerInterface;

use function class_exists;

/** Builds any class without constructor arguments; the containers of the library are deprecated. */
final class AutowiringContainer implements ContainerInterface
{
    /** @var array<string, object> */
    private array $services = [];

    public function get(string $id): object
    {
        return $this->services[$id] ??= new $id();
    }

    public function has(string $id): bool
    {
        return class_exists($id);
    }
}
