<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\Type;

/** Its type is only reachable by its name. */
#[Type(name: 'ShownPuppy', default: false)]
class ShownPuppy extends Dog
{
}
