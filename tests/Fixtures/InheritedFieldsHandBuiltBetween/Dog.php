<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltBetween;

use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\SourceField;

/** Its type is built by hand, which does not read this attribute; the types of the classes below do. */
#[SourceField(name: 'sound', sourceName: 'bark', attributes: [new Logged()])]
class Dog extends Animal
{
    public function getBark(): string
    {
        return 'guarded';
    }
}
