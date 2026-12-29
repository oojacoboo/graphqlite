<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\AttributeSubclass;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiCost;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiField;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\ApiSourceField;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\RequiresLogin;

#[Type]
#[ApiSourceField(name: 'pages')]
#[SourceField(name: 'chapters', attributes: [new ApiCost(complexity: 5)])]
final class Book
{
    #[ApiField]
    public string $title = 'Indiana';

    #[Field]
    #[RequiresLogin]
    public function price(): int
    {
        return 10;
    }

    public function pages(): int
    {
        return 300;
    }

    public function chapters(): int
    {
        return 12;
    }
}
