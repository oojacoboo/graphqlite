<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedContext;

use TheCodingMachine\GraphQLite\Context\Context;

/** A context that GraphQLite 8 cleared before each request */
class AppContext extends Context
{
    private string|null $user = null;

    public function user(string $signedIn): string
    {
        return $this->user ??= $signedIn;
    }

    public function reset(): void
    {
        $this->user = null;
    }
}
