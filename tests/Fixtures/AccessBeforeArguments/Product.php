<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\FailWith;
use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Prefetch;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Type;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives\Uppercase;

#[Type]
final class Product
{
    public function __construct(
        #[Field]
        public readonly int $id,
        #[Field]
        public int $discount = 0,
    ) {
    }

    #[Field]
    #[Logged]
    public function margin(#[Prefetch('loadMargins')] string $margin): string
    {
        return $margin;
    }

    #[Field]
    #[Right('READ')]
    #[FailWith('hidden')]
    public function marginOrHidden(#[Prefetch('loadMargins')] string $margin): string
    {
        return $margin;
    }

    #[Field]
    #[Logged]
    #[Uppercase]
    public function wrappedMargin(#[Prefetch('loadMargins')] string $margin): string
    {
        return $margin;
    }

    #[Field]
    #[Logged]
    #[Uppercase]
    public function wrappedMargins(#[Prefetch('loadNames')] string $names, #[Prefetch('loadMargins')] string $margin): string
    {
        return $names . $margin;
    }

    /** @param list<self> $products */
    public static function loadNames(array $products): string
    {
        return 'names ';
    }

    /** @param list<self> $products */
    public static function loadMargins(array $products, ProductReference $comparedTo): string
    {
        Calls::$names[] = 'prefetch';

        return 'as product ' . $comparedTo->id;
    }
}
