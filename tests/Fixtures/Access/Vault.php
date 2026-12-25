<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\Type;

/** Access rules on fields that are not a method of the class. */
#[Type]
#[SourceField(name: 'sourceField', attributes: [new Logged()])]
#[MagicField(name: 'magicField', phpType: 'string', attributes: [new Right('READ')])]
class Vault
{
    #[Field]
    #[Security('this.isOwnedBy(user)')]
    public string $property = 'secret';

    public function getSourceField(): string
    {
        return 'secret';
    }

    public function __get(string $name): string
    {
        return 'secret';
    }

    public function isOwnedBy(object|null $user): bool
    {
        return $user !== null;
    }
}
