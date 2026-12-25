<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;

use function array_key_exists;
use function class_alias;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Field extends AbstractGraphQLElement
{
    /**
     * Input/Output type names for which this fields should be applied to.
     *
     * @var string[]|null
     */
    private array|null $for = null;

    private string|null $description;
    private string|null $inputType;

    /**
     * @param mixed[] $attributes
     * @param string|string[] $for
     */
    public function __construct(
        array $attributes = [],
        string|null $name = null,
        string|null $outputType = null,
        string|array|null $for = null,
        string|null $description = null,
        string|null $inputType = null,
    ) {
        if (array_key_exists('prefetchMethod', $attributes)) {
            throw new GraphQLRuntimeException('#[Field(prefetchMethod: ...)] was removed in GraphQLite 9. Put #[Prefetch(\'' . $attributes['prefetchMethod'] . '\')] on the parameter that receives the data.');
        }

        parent::__construct($attributes, $name, $outputType);

        $this->description = $description ?? $attributes['description'] ?? null;
        $this->inputType = $inputType ?? $attributes['inputType'] ?? null;

        $forValue = $for ?? $attributes['for'] ?? null;
        if (! $forValue) {
            return;
        }

        $this->for = (array) $forValue;
    }

    /** @return string[]|null */
    public function getFor(): array|null
    {
        return $this->for;
    }

    public function getDescription(): string|null
    {
        return $this->description;
    }

    public function getInputType(): string|null
    {
        return $this->inputType;
    }
}

class_alias(Field::class, 'TheCodingMachine\GraphQLite\Attributes\Field');
