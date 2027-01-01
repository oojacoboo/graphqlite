<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use function get_class;

/**
 * Resolves field by calling a callable.
 */
final class ServiceResolver implements ResolverInterface
{
    /**
     * @var callable
     * @psalm-var callable-array&array{0:object, 1:string}
     */
    private $callable;

    /**
     * @param callable-array&array{0:object, 1:string} $callable
     * @param bool $passesSource Whether the method takes the object it extends as its first parameter
     */
    public function __construct(callable $callable, private readonly bool $passesSource = false)
    {
        $this->callable = $callable;
    }

    /** @return callable-array&array{0:object, 1:string} */
    public function callable(): callable
    {
        return $this->callable;
    }

    public function passesSource(): bool
    {
        return $this->passesSource;
    }

    /** The object being resolved when the method takes it, the service otherwise */
    public function executionSource(object|null $source): object|null
    {
        return $this->passesSource ? $source : $this->callable[0];
    }

    public function __invoke(object|null $source, mixed ...$args): mixed
    {
        $callable = $this->callable;

        return $this->passesSource ? $callable($source, ...$args) : $callable(...$args);
    }

    public function toString(): string
    {
        $class = get_class($this->callable[0]);

        return $class . '::' . $this->callable[1] . '()';
    }
}
