<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\Decorate;
use TheCodingMachine\GraphQLite\Attributes\Factory;
use TheCodingMachine\GraphQLite\Exceptions\GraphQLException;

final class ProductReferenceFactory
{
    /** Only product 1 exists */
    #[Factory]
    public static function find(int $id): ProductReference
    {
        Calls::$names[] = 'factory';

        return $id === 1 ? new ProductReference($id) : throw new GraphQLException('No product ' . $id);
    }

    #[Decorate('ProductReferenceInput')]
    public static function discount(ProductReference $product, int $discount = 0): ProductReference
    {
        Calls::$names[] = 'decorator';
        $product->discount = $discount;

        return $product;
    }
}
