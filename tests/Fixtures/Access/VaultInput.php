<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Security;

/** Access rules on input fields that are not a setter. */
#[Input]
class VaultInput
{
    #[Field]
    #[Logged]
    #[Security('this.constructorParameter == property', message: 'Not the same.')]
    public string $property;

    public function __construct(
        #[Field]
        #[Security("constructorParameter == 'secret'")]
        public readonly string $constructorParameter,
    ) {
    }
}
