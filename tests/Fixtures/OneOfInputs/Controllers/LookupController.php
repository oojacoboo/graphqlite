<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Controllers;

use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Models\BookReference;
use TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Models\OrderLookup;
use TheCodingMachine\GraphQLite\Tests\Fixtures\OneOfInputs\Models\ProductLookup;

use function array_map;
use function implode;

final class LookupController
{
    #[Query]
    public function product(ProductLookup $lookup): string
    {
        return $lookup->sku ?? 'id ' . $lookup->id;
    }

    /** @param ProductLookup[] $lookups */
    #[Query]
    public function products(array $lookups): string
    {
        return implode(', ', array_map($this->product(...), $lookups));
    }

    #[Query]
    public function order(OrderLookup $lookup): string
    {
        return $lookup->number ?? 'order of ' . $lookup->product?->sku;
    }

    #[Query]
    public function book(BookReference $book): string
    {
        return $book->isbn ?? 'titled ' . $book->title;
    }
}
