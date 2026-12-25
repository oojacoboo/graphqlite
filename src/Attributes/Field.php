<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Attributes;

use Attribute;

use function class_alias;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Field extends AbstractGraphQLElement
{
    /** @var string[]|null */
    private readonly array|null $for;

    /** @param string|string[]|null $for The names of the output and input types that get this field; null for all of them */
    public function __construct(
        string|null $name = null,
        string|null $outputType = null,
        string|array|null $for = null,
        string|null $description = null,
        private readonly string|null $inputType = null,
    ) {
        parent::__construct($name, $outputType, $description);

        $this->for = $for ? (array) $for : null;
    }

    /** @return string[]|null */
    public function getFor(): array|null
    {
        return $this->for;
    }

    public function getInputType(): string|null
    {
        return $this->inputType;
    }
}

class_alias(Field::class, 'TheCodingMachine\GraphQLite\Annotations\Field');
