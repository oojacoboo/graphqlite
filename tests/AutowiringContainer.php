<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Psr\Container\ContainerInterface;

use function class_exists;

/** Holds the services it is given and builds any class without constructor arguments. */
final class AutowiringContainer implements ContainerInterface
{
    /** @param array<string, mixed> $services */
    public function __construct(private array $services = [])
    {
    }

    public function get(string $id): mixed
    {
        return $this->services[$id] ??= new $id();
    }

    public function has(string $id): bool
    {
        return isset($this->services[$id]) || class_exists($id);
    }
}
