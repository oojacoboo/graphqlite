<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Misspelled;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
final class Wallet
{
    #[Field]
    public string $cash = 'unguarded';
}
