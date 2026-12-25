<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access;

use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Security;

/** Expressions that cannot be parsed. */
class BrokenController
{
    #[Query]
    #[Security('this is not an expression')]
    public function malformed(): string
    {
        return 'secret';
    }

    #[Query]
    #[Security('no_such_function(this)')]
    public function unknownFunction(): string
    {
        return 'secret';
    }

    #[Query]
    public function writeMalformed(MalformedInput $input): string
    {
        return $input->value;
    }

    #[Query]
    public function writeUnknownFunction(UnknownFunctionInput $input): string
    {
        return $input->value;
    }
}
