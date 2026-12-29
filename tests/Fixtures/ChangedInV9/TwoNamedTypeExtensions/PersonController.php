<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\TwoNamedTypeExtensions;

use TheCodingMachine\GraphQLite\Attributes\Query;

/** The default type comes first, so the type with the extensions is mapped while the extensions are being found. */
class PersonController
{
    #[Query]
    public function person(): Person
    {
        return new Person();
    }

    #[Query(outputType: 'PersonSummary')]
    public function personSummary(): Person
    {
        return new Person();
    }
}
