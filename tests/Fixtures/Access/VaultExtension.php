<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Security;

#[ExtendType(class: Vault::class)]
class VaultExtension
{
    /** The expression sees the vault as "this", and "value" is not the vault that the method gets first. */
    #[Field]
    #[Security("this.isOwnedBy(user) and value == 'secret'")]
    public function extended(Vault $vault, string $value = 'secret'): string
    {
        return $value;
    }
}
