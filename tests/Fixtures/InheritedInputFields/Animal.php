<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;

#[Input]
class Animal
{
    #[Field]
    public string $sound = 'none';

    #[Field]
    public string $color = 'none';

    #[Field(for: ['PuppyInput'])]
    public string $teeth = 'none';

    public string $tag = 'none';

    #[Field]
    public function setTag(string $tag = 'none'): void
    {
        $this->tag = $tag;
    }
}
