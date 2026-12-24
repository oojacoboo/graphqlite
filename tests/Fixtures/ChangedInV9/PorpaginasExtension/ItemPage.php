<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\PorpaginasExtension;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** The recommended form. */
#[Type]
final class ItemPage
{
    #[Field]
    public function total(): int
    {
        return 1;
    }
}
