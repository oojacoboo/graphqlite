<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses;

use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Attributes\Query;

class InvoiceController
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

    #[Query]
    public function report(): Report
    {
        return new Report();
    }

    #[Mutation]
    public function addInvoice(InvoiceInput $invoice): bool
    {
        return $invoice->total > 0;
    }
}
