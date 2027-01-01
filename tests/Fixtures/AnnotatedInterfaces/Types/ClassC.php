<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AnnotatedInterfaces\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;

class ClassC extends ClassB implements WizzInterface
{
    #[Field]
    public function getWizz(): string
    {
        return 'wizz';
    }
}
