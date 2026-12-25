<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Porpaginas\Names;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** Keeps the name that the generated type had. */
#[Type(name: 'PorpaginasResult_Item')]
class OwnPage
{
    #[Field]
    public int $total = 1;
}
