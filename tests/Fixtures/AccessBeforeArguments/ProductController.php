<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments;

use TheCodingMachine\GraphQLite\Attributes\FailWith;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Right;
use TheCodingMachine\GraphQLite\Attributes\Security;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives\Kept;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AccessBeforeArguments\Directives\Uppercase;

final class ProductController
{
    #[Query]
    public function product(): Product
    {
        return new Product(1);
    }

    #[Query]
    #[Logged]
    public function logged(ProductReference $product): string
    {
        return 'product ' . $product->id;
    }

    #[Query]
    #[Right('READ')]
    public function right(ProductReference $product): string
    {
        return 'product ' . $product->id;
    }

    #[Query]
    #[Logged]
    #[Right('READ')]
    #[FailWith('hidden')]
    public function withFallback(ProductReference $product): string
    {
        return 'product ' . $product->id;
    }

    #[Query]
    #[Security('product.id == 2')]
    #[Logged]
    public function loggedAndSecurity(ProductReference $product): string
    {
        return 'product ' . $product->id;
    }

    #[Query]
    #[Logged]
    #[Uppercase]
    public function wrappedLogged(ProductReference $product): string
    {
        return 'product ' . $product->id;
    }

    #[Query]
    #[Right('READ')]
    #[FailWith('hidden')]
    #[Uppercase]
    public function wrappedWithFallback(ProductReference $product): string
    {
        return 'product ' . $product->id;
    }

    #[Query]
    #[Logged]
    #[Security('product.id == 2', failWith: 'hidden')]
    #[Uppercase]
    public function wrappedSecurity(ProductReference $product): string
    {
        return 'product ' . $product->id;
    }

    #[Query]
    #[Logged]
    #[Kept]
    public function kept(ProductReference $product): string
    {
        return 'product ' . $product->id;
    }

    #[Mutation]
    #[Logged]
    public function addContact(ContactInput $contact): string
    {
        return $contact->getEmail();
    }

    #[Mutation]
    public function addOrder(OrderInput $order): string
    {
        return 'product ' . $order->product->id;
    }

    #[Mutation]
    public function addWish(WishInput $wish): string
    {
        return 'product ' . $wish->getProduct()->id;
    }

    #[Mutation]
    public function addGift(GiftInput $gift): string
    {
        return 'product ' . $gift->product->id;
    }

    #[Mutation]
    public function addParcel(ParcelInput $parcel): string
    {
        return 'product ' . $parcel->product->id;
    }

    #[Mutation]
    public function addReview(ReviewInput $review): string
    {
        return 'product ' . $review->product->id;
    }
}
