<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\InterfaceType;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;

/** Raises a notice while the types to extend are listed. */
#[ExtendType(name: 'DogSummary')]
class DogSummaryExtension
{
    #[Field]
    public function breed(Dog $dog): string
    {
        return 'Beagle';
    }
}
