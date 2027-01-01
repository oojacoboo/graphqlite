<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\FieldAddedTwice;

use TheCodingMachine\GraphQLite\Attributes\Query;

class ContactController
{
    #[Query]
    public function contact(): Contact
    {
        return new Contact();
    }

    #[Query]
    public function customer(): Customer
    {
        return new Customer();
    }
}
