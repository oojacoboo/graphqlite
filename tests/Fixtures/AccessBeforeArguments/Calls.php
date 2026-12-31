<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

/** The checks that let the caller through, and the directives and what builds the arguments that ran, in order */
final class Calls
{
    /** @var list<string> */
    public static array $names = [];
}
