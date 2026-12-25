<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DocblockTypes\Models;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** Published as an interface, because {@see SaleCatalog} extends it. */
#[Type]
class Catalog
{
    #[Field]
    public string $season = 'winter';
}
