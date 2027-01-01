<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Server\PersistedQuery;

use DateInterval;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Server\OperationParams;
use Psr\SimpleCache\CacheInterface;

use function hash;
use function is_string;
use function mb_strtolower;
use function preg_match;

/**
 * Uses cache to automatically store persisted queries, a.k.a. Apollo automatic persisted queries.
 *
 * The id comes from the client and the cache may hold other entries of the application, so an entry counts as a query
 * only when the id is its SHA-256 hash.
 */
class CachePersistedQueryLoader
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly DateInterval|null $ttl = null,
    ) {
    }

    public function __invoke(string $queryId, OperationParams $operation): string|DocumentNode
    {
        $queryId = mb_strtolower($queryId);
        $query = $this->isHash($queryId) ? $this->cache->get($queryId) : null;

        if (is_string($query) && $this->queryMatchesId($queryId, $query)) {
            return $query;
        }

        $query = $operation->query;

        if (! $query) {
            throw new PersistedQueryNotFoundException();
        }

        if (! $this->queryMatchesId($queryId, $query)) {
            throw new PersistedQueryIdInvalidException();
        }

        $this->cache->set($queryId, $query, $this->ttl);

        return $query;
    }

    private function isHash(string $queryId): bool
    {
        return preg_match('/^[0-9a-f]{64}$/D', $queryId) === 1;
    }

    private function queryMatchesId(string $queryId, string $query): bool
    {
        return $queryId === hash('sha256', $query);
    }
}
