<?php


namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;


#[Type]
class ClassD extends ClassC
{
    #[Field]
    public function getClassD(): string
    {
        return 'classD';
    }
}