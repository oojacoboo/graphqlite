<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Exceptions\GraphQLException;

#[Input]
final class ContactInput
{
    private string $email = '';

    #[Field]
    public function setEmail(string $email): void
    {
        Calls::$names[] = 'setter';
        $this->email = $email !== 'taken@example.com' ? $email : throw new GraphQLException('That email is taken');
    }

    public function getEmail(): string
    {
        return $this->email;
    }
}
