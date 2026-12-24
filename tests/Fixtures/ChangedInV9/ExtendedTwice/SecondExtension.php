<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ExtendedTwice;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;

#[ExtendType(class: Lamp::class)]
class SecondExtension
{
    #[Field]
    public function shout(Lamp $lamp): string
    {
        return 'second';
    }

    #[Field]
    public function whisper(Lamp $lamp): string
    {
        return 'second';
    }
}
