<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\Logged;

/** A guarded field with a setter */
#[Input]
final class WishInput
{
    private ProductReference $product;

    #[Field]
    #[Logged]
    public function setProduct(ProductReference $product): void
    {
        $this->product = $product;
    }

    public function getProduct(): ProductReference
    {
        return $this->product;
    }
}
