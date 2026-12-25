<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InputFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\Undefined;

/** Every way to hydrate an input field: required, with a default, and omittable */
#[Input]
final class BookInput
{
    #[Field]
    public string $property;

    #[Field]
    public string $propertyWithDefault = 'property';

    #[Field]
    public string|Undefined|null $omittableProperty;

    public function __construct(
        #[Field]
        public readonly string $promoted,
        #[Field]
        public readonly string|Undefined|null $omittablePromoted,
        #[Field]
        public readonly string $promotedWithDefault = 'promoted',
    ) {
    }

    #[Field]
    public function setSetter(string $setter): void
    {
    }

    #[Field]
    public function setSetterWithDefault(string $setterWithDefault = 'setter'): void
    {
    }

    #[Field]
    public function setOmittableSetter(string|Undefined|null $omittableSetter): void
    {
    }
}
