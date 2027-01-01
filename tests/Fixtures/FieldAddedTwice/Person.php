<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\Field;

/** A class without a type between two that have one. */
abstract class Person extends Party
{
    #[Field]
    public string $name = 'Kate';

    public string $taxId = 'guarded';
}
