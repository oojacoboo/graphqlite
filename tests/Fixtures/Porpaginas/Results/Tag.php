<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Results;

use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
class Tag implements Named
{
    public function getName(): string
    {
        return 'tag';
    }
}
