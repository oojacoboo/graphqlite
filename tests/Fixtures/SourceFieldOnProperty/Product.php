<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\SourceFieldOnProperty;

final readonly class Product
{
    /** @param list<string> $colors */
    public function __construct(
        /** The name on the label */
        public string $name,
        /** @var list<string> Shown below the name */
        public array $tags,
        public array $colors,
        public string|null $note,
        /** @deprecated Use name */
        public string $title,
        public float $cost,
        public string $sku,
        public int $id,
        public string $madeOn,
        public string $brand,
    ) {
    }

    public function getBrand(): string
    {
        return 'Brand ' . $this->brand;
    }
}
