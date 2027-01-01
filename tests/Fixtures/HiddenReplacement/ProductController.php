<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\HiddenReplacement;

use TheCodingMachine\GraphQLite\Attributes\Query;

class ProductController
{
    #[Query]
    public function product(bool $book = false): Product
    {
        return $book ? new Book() : new Product();
    }

    #[Query]
    public function book(): Book
    {
        return new Book();
    }

    #[Query]
    public function comic(): Comic
    {
        return new Comic();
    }

    #[Query]
    public function magazine(): Magazine
    {
        return new Magazine();
    }

    #[Query]
    public function saveProduct(ProductData $data): string
    {
        return $data->price . ', ' . $data->stock;
    }

    #[Query]
    public function saveBook(BookData $data): string
    {
        return $data->price . ', ' . $data->stock;
    }

    #[Query]
    public function saveComic(ComicData $data): string
    {
        return $data->price . ', ' . $data->stock;
    }

    #[Query]
    public function saveMagazine(MagazineData $data): string
    {
        return $data->price . ', ' . $data->stock;
    }
}
