<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use WeakMap;

use function md5;
use function serialize;

/**
 * The batches of one prefetched parameter in one operation
 *
 * @internal
 */
final class PrefetchBuffer
{
    /** @var array<string, PrefetchBatch> The last batch, by hash of the arguments */
    private array $lastBatches = [];

    /** @var WeakMap<object, array<string, PrefetchBatch>> The batches a source is in, by hash of the arguments */
    private WeakMap $batches;

    public function __construct()
    {
        $this->batches = new WeakMap();
    }

    /**
     * The batch that holds the source for these arguments, joining the one still open when it is new
     *
     * @param array<string, mixed> $arguments
     */
    public function register(object $source, array $arguments): PrefetchBatch
    {
        $hash = md5(serialize($arguments));
        $batches = $this->batches[$source] ?? [];
        if (isset($batches[$hash])) {
            return $batches[$hash];
        }

        $batch = $this->lastBatches[$hash] ?? null;
        if ($batch === null || ! $batch->isOpen()) {
            $batch = $this->lastBatches[$hash] = new PrefetchBatch();
        }

        $batch->add($source);
        $batches[$hash] = $batch;
        $this->batches[$source] = $batches;

        return $batch;
    }
}
