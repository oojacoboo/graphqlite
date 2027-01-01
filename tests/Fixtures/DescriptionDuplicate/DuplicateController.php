<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DescriptionDuplicate;

use TheCodingMachine\GraphQLite\Attributes\Query;

class DuplicateController
{
    #[Query]
    public function book(): Book
    {
        return new Book();
    }
}
