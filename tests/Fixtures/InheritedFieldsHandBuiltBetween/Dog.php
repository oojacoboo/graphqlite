<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltBetween;

use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\SourceField;

/** Its type is built by hand, which does not read this attribute; the types of the classes below do. */
#[SourceField(name: 'sound', sourceName: 'bark', annotations: [new Logged()])]
class Dog extends Animal
{
    public function getBark(): string
    {
        return 'guarded';
    }
}
