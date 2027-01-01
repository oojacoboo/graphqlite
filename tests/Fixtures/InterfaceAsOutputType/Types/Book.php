<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InterfaceAsOutputType\Types;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
class Book implements ProductInterface
{
    public function __construct(private string $name)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    #[Field]
    public function getAuthor(): string
    {
        return 'Franz Kafka';
    }
}
