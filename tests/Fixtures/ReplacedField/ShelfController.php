<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ReplacedField;

use TheCodingMachine\GraphQLite\Annotations\Query;

class ShelfController
{
    #[Query]
    public function shelf(): Shelf
    {
        return new Shelf();
    }

    #[Query]
    public function describe(ShelfInput $shelf): string
    {
        return $shelf->describe();
    }
}
