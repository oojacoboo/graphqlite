<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsTypeClassAcross;

class Animal
{
    public string $sound = 'open';

    public string $coat = 'open';

    public function getTail(): string
    {
        return 'open';
    }
}
