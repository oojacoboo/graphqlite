<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Access\OnClasses;

use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\Query;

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
