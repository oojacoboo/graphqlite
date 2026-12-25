<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use Closure;

/**
 * Undoes what an extension added to a type before it failed
 *
 * @internal
 */
trait DropsFailedExtension
{
    /**
     * Returns what drops the fields added after this call
     *
     * @internal
     */
    public function savepoint(): Closure
    {
        $fieldsCallables = $this->fieldsCallables;

        return function () use ($fieldsCallables): void {
            $this->fieldsCallables = $fieldsCallables;
        };
    }
}
