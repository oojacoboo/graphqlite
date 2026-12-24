<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\SourceFieldMethod;

final class Ticket
{
    private function total(): int
    {
        return 10;
    }

    public function getFee(): int
    {
        return 1;
    }

    /** @param array<mixed> $arguments */
    public function __call(string $name, array $arguments): int
    {
        return $this->total();
    }
}
