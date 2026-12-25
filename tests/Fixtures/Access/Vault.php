<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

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
