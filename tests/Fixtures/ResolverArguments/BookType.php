<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ResolverArguments;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Prefetch;
use TheCodingMachine\GraphQLite\Annotations\Type;

use function sprintf;

#[Type(class: Book::class)]
final class BookType
{
    /** @param array<string, int> $prices */
    #[Field]
    public function price(Book $book, #[Prefetch('prefetchPrices')] array $prices, string $currency): string
    {
        return sprintf('%s: %d %s', $book->title, $prices[$book->title], $currency);
    }

    /**
     * @param iterable<Book> $books
     *
     * @return array<string, int>
     */
    public static function prefetchPrices(iterable $books, int $discount): array
    {
        $prices = [];
        foreach ($books as $book) {
            $prices[$book->title] = 20 - $discount;
        }

        return $prices;
    }
}
