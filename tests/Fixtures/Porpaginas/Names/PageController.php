<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Names;

use TheCodingMachine\GraphQLite\Annotations\Query;

class PageController
{
    #[Query]
    public function page(): OwnPage
    {
        return new OwnPage();
    }
}
