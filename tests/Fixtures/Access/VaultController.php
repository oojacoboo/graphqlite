<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Annotations\Query;

class VaultController
{
    #[Query]
    public function vault(): Vault
    {
        return new Vault();
    }

    #[Query]
    public function fill(VaultInput $input): string
    {
        return $input->property;
    }
}
