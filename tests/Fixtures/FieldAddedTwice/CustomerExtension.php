<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\ExtendType;
use TheCodingMachine\GraphQLite\Attributes\Field;

/** Replaces a field that the parent type has from an extension. */
#[ExtendType(class: Customer::class)]
class CustomerExtension
{
    #[Field]
    public function phone(Customer $customer): string
    {
        return 'of the customer';
    }
}
