<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Cache;

use DateInterval;
use Symfony\Component\Cache\CacheItem;
use Symfony\Component\Cache\Psr16Cache;

use function is_array;
use function is_int;
use function iterator_to_array;

/**
 * Symfony's PSR-16 cache, refusing a key before the entry is queued.
 *
 * With `zend.assertions` off, Symfony queues an entry under a key it refuses and then fails on that entry at every
 * later read and write of the pool.
 *
 * @internal
 */
final class KeyCheckedCache extends Psr16Cache
{
    /**
     * @param string $key
     * @param mixed $value
     * @param int|DateInterval|null $ttl
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint
     */
    public function set($key, $value, $ttl = null): bool
    {
        CacheItem::validateKey($key);

        return parent::set($key, $value, $ttl);
    }

    /**
     * @param iterable<string|int, mixed> $values
     * @param int|DateInterval|null $ttl
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint
     */
    public function setMultiple($values, $ttl = null): bool
    {
        if (! is_array($values)) {
            $values = iterator_to_array($values);
        }

        foreach ($values as $key => $value) {
            // PHP turns a numeric string key of an array into an integer, which Symfony accepts here
            if (is_int($key)) {
                continue;
            }

            CacheItem::validateKey($key);
        }

        return parent::setMultiple($values, $ttl);
    }
}
