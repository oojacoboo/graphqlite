<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Field;

/** A class without a type. */
abstract class Printed
{
    #[Field]
    public string $author = 'open';

    #[Field]
    public string $text = 'open';
}
