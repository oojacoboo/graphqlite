<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses;

use TheCodingMachine\GraphQLite\Annotations\Query;

class ArchiveController extends BaseController
{
    #[Query]
    public function archive(): string
    {
        return 'archive';
    }
}
