<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Cache;

use Psr\SimpleCache\CacheInterface;
use ReflectionClass;

use function str_replace;

/** Caches what is computed from the file of a class, and from those of its parents, traits and interfaces if asked to */
final class ClassBoundCache
{
    /** @param ModificationTimes|null $modificationTimes New for each schema build, or null to never look at the files */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly ModificationTimes|null $modificationTimes,
    ) {
    }

    /**
     * @param callable(): TReturn $resolver
     *
     * @return TReturn
     *
     * @template TReturn
     */
    public function get(
        ReflectionClass $reflectionClass,
        callable $resolver,
        string $key,
        bool $withInheritance = false,
    ): mixed
    {
        $cacheKey = $reflectionClass->getName() . '__' . $key;
        $cacheKey = str_replace(['\\', '{', '}', '(', ')', '/', '@', ':'], '_', $cacheKey);

        /** @var array{data: TReturn, snapshot: FilesSnapshot|null}|null $item */
        $item = $this->cache->get($cacheKey);

        if ($item !== null && ($this->modificationTimes === null || $item['snapshot']?->changed($this->modificationTimes) === false)) {
            return $item['data'];
        }

        $item = [
            'data' => $resolver(),
            'snapshot' => $this->modificationTimes === null
                ? null
                : FilesSnapshot::forClass($reflectionClass, $withInheritance, $this->modificationTimes),
        ];

        $this->cache->set($cacheKey, $item);

        return $item['data'];
    }
}
