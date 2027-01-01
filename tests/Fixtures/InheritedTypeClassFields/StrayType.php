<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedTypeClassFields;

use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: Stray::class)]
class StrayType extends PuppyType
{
}
