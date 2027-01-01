<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types;

use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: ParentInterface::class)]
#[SourceField(name: 'parentValue')]
class ParentInterfaceType
{
}
