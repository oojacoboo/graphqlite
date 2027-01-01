<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Server\PersistedQuery;

use GraphQL\Language\AST\DocumentNode;
use GraphQL\Server\OperationParams;
use GraphQL\Server\ServerConfig;

/**
 * Returns a copy of each parsed document that another loader returns
 *
 * Prefetched data is kept by parsed operation, so requests that execute one document would share it.
 *
 * @internal
 *
 * @phpstan-import-type PersistedQueryLoader from ServerConfig
 */
final class CopyingPersistedQueryLoader
{
    /** @var PersistedQueryLoader */
    private readonly mixed $loader;

    /** @param PersistedQueryLoader $loader */
    public function __construct(callable $loader)
    {
        $this->loader = $loader;
    }

    /** @return string|DocumentNode Whatever else the loader returns is left for Webonyx to refuse */
    public function __invoke(string $queryId, OperationParams $operation): mixed
    {
        $query = ($this->loader)($queryId, $operation);

        return $query instanceof DocumentNode ? $query->cloneDeep() : $query;
    }
}
