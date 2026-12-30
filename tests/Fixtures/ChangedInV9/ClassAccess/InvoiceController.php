<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\ClassAccess;

use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Shared\BaseController;

class InvoiceController extends BaseController
{
    #[Query]
    public function invoice(): Invoice
    {
        return new Invoice();
    }

    #[Query]
    #[Logged]
    public function receipt(): Receipt
    {
        return new Receipt();
    }

    #[Mutation]
    public function addInvoice(InvoiceInput $invoice): bool
    {
        return $invoice->total > 0;
    }
}
