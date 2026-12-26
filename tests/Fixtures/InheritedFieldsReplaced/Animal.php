<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\Field;

/** A class without a type between two classes that have one. */
abstract class Animal extends Living implements Vocal
{
    #[Field]
    public string $sound = 'open';

    #[Field(for: ['Puppy'])]
    public string $teeth = 'open';

    #[Field]
    public function getCall(): string
    {
        return 'open';
    }
}
