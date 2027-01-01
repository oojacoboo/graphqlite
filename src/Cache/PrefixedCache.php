<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Cache;

use DateInterval;
use Generator;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Cache\CacheItem;
use Symfony\Component\Cache\Exception\InvalidArgumentException;

use function array_filter;
use function array_key_exists;
use function array_keys;
use function array_values;
use function get_debug_type;
use function is_int;
use function is_iterable;
use function iterator_to_array;
use function sprintf;

/**
 * Puts a prefix before each key of the application's cache, and refuses the keys that PSR-16 reserves.
 *
 * What the application's cache throws reaches the caller. Symfony's Psr16Adapter also adds a prefix, but it turns an
 * error of the cache into a miss.
 *
 * The parameters are mixed because version 1 of psr/simple-cache leaves them untyped.
 *
 * @internal
 */
final class PrefixedCache implements CacheInterface
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly string $prefix,
    ) {
    }

    /** @param string $key */
    public function get(mixed $key, mixed $default = null): mixed
    {
        return $this->cache->get($this->prefixed($key), $default);
    }

    /**
     * @param string $key
     * @param int|DateInterval|null $ttl
     */
    public function set(mixed $key, mixed $value, mixed $ttl = null): bool
    {
        return $this->cache->set($this->prefixed($key), $value, $ttl);
    }

    /** @param string $key */
    public function delete(mixed $key): bool
    {
        return $this->cache->delete($this->prefixed($key));
    }

    /** Empties the whole cache of the application, because PSR-16 has no way to find the keys of one prefix */
    public function clear(): bool
    {
        return $this->cache->clear();
    }

    /**
     * @param iterable<string> $keys
     *
     * @return iterable<string, mixed>
     */
    public function getMultiple(mixed $keys, mixed $default = null): iterable
    {
        $prefixedKeys = $this->prefixedKeys($keys);
        $storedValues = iterator_to_array($this->cache->getMultiple(array_values($prefixedKeys), $default));

        $values = [];
        foreach ($prefixedKeys as $key => $prefixedKey) {
            $values[$key] = array_key_exists($prefixedKey, $storedValues) ? $storedValues[$prefixedKey] : $default;
        }

        if (array_filter(array_keys($values), is_int(...)) !== []) {
            return self::withStringKeys($values);
        }

        /** @var array<string, mixed> $stringKeyed No key is an integer */
        $stringKeyed = $values;

        return $stringKeyed;
    }

    /**
     * @param iterable<mixed> $values
     * @param int|DateInterval|null $ttl
     */
    public function setMultiple(mixed $values, mixed $ttl = null): bool
    {
        $prefixedValues = [];
        foreach (iterator_to_array($values) as $key => $value) {
            // An array has an integer for a key of digits
            $prefixedValues[$this->prefixed(is_int($key) ? (string) $key : $key)] = $value;
        }

        return $this->cache->setMultiple($prefixedValues, $ttl);
    }

    /** @param iterable<string> $keys */
    public function deleteMultiple(mixed $keys): bool
    {
        return $this->cache->deleteMultiple(array_values($this->prefixedKeys($keys)));
    }

    /** @param string $key */
    public function has(mixed $key): bool
    {
        return $this->cache->has($this->prefixed($key));
    }

    private function prefixed(mixed $key): string
    {
        return $this->prefix . '_' . CacheItem::validateKey($key);
    }

    /** @return array<string> By the key without the prefix */
    private function prefixedKeys(mixed $keys): array
    {
        if (! is_iterable($keys)) {
            throw new InvalidArgumentException(sprintf('Cache keys must be array or Traversable, "%s" given.', get_debug_type($keys)));
        }

        $prefixedKeys = [];
        foreach ($keys as $key) {
            $prefixedKeys[$key] = $this->prefixed($key);
        }

        return $prefixedKeys;
    }

    /**
     * Gives a key of digits back as the string it was asked with, which an array cannot hold
     *
     * @param array<mixed> $values
     *
     * @return Generator<string, mixed>
     */
    private static function withStringKeys(array $values): Generator
    {
        foreach ($values as $key => $value) {
            yield (string) $key => $value;
        }
    }
}
