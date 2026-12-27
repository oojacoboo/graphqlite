<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Discovery;

use Closure;
use Kcs\ClassFinder\Finder\FinderInterface;
use ReflectionClass;
use Traversable;

final class KcsClassFinder implements VersionedClassFinder
{
    /** @param (Closure(string): bool)|null $pathFilter Kept by {@see withPathFilter()}, which replaces any other filter of the finder */
    public function __construct(
        private FinderInterface $finder,
        private readonly string $hash,
        private readonly SnapshotFileFinder|null $fileFinder = null,
        private readonly Closure|null $pathFilter = null,
    ) {
    }

    public function withPathFilter(callable $filter): ClassFinder
    {
        $pathFilter = $this->pathFilter;
        $that = clone $this;
        $that->finder = (clone $that->finder)->pathFilter(
            $pathFilter === null ? $filter : static fn (string $path): bool => $pathFilter($path) && $filter($path),
        );

        return $that;
    }

    /** @return Traversable<class-string, ReflectionClass> */
    public function getIterator(): Traversable
    {
        if ($this->fileFinder === null) {
            return $this->finder->getIterator();
        }

        return $this->iterateAndSaveFiles($this->fileFinder);
    }

    public function hash(): string
    {
        return $this->hash;
    }

    public function filesVersion(): string|null
    {
        return $this->fileFinder?->version();
    }

    /** @return Traversable<class-string, ReflectionClass> */
    private function iterateAndSaveFiles(SnapshotFileFinder $fileFinder): Traversable
    {
        yield from $this->finder->getIterator();

        $fileFinder->save();
    }
}
